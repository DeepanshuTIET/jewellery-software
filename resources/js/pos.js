import { calculateInvoice, calculateItem } from './price-calculator.js';

/** Item fields posted to the server, in the shape PosController::store expects. */
export const ITEM_FIELDS = [
    'inventory_item_id', 'product_name', 'metal_type', 'purity',
    'gross_weight', 'stone_weight', 'net_weight', 'metal_rate',
    'making_charge_type', 'making_charge_rate', 'wastage_pct',
    'stone_charge', 'diamond_charge', 'hallmark_charge', 'other_charge',
    'discount', 'gst_rate',
];

const VERIFY_DELAY_MS = 300;

export const inr = (value) => Number(value || 0).toLocaleString('en-IN', { style: 'currency', currency: 'INR' });

/**
 * POS cart. Totals are calculated locally on every keystroke (price-calculator.js mirrors the
 * server), then confirmed by /pos/calculate. The server figure is shown whenever it is
 * available because it is the one that gets invoiced.
 */
export default function jewelleryPos({ catalog, branchId, customItemRate, calculateUrl }) {
    // Kept outside Alpine's reactive proxy: AbortController breaks when proxied.
    let verifyTimer = null;
    let inFlight = null;
    let nextUid = 1;

    return {
        ITEM_FIELDS,
        catalog,
        branchId: String(branchId ?? ''),
        search: '',
        cart: [],
        gstType: 'intra',
        discountAmount: 0,
        oldGoldDeduction: 0,
        advanceAdjusted: 0,
        schemeAdjusted: 0,
        paidAmount: 0,
        paidTouched: false,
        server: { state: 'idle', totals: null },

        init() {
            this.$watch('fingerprint', () => {
                this.scheduleVerify(); // drops the stale server figure first
                this.syncPaid();
            });
        },

        get fingerprint() {
            return JSON.stringify([this.cart, this.options()]);
        },

        options() {
            return {
                gst_type: this.gstType,
                discount_amount: this.discountAmount,
                old_gold_deduction: this.oldGoldDeduction,
                advance_adjusted: this.advanceAdjusted,
                scheme_adjusted: this.schemeAdjusted,
            };
        },

        get totals() {
            return this.server.totals ?? calculateInvoice(this.cart, this.options());
        },

        get serverStatus() {
            return {
                idle: { message: '', tone: '' },
                pending: { message: 'Checking total with server…', tone: 'text-slate-400' },
                match: { message: 'Total confirmed by server.', tone: 'text-emerald-300' },
                differs: { message: 'Server total differs from the preview. The server figure above will be invoiced.', tone: 'text-amber-300' },
                error: { message: "Couldn't reach the server to confirm. The total is recalculated when you save.", tone: 'text-rose-300' },
            }[this.server.state];
        },

        lineTotal(row) {
            return calculateItem(row).line_total;
        },

        /** Rate shown in tax labels, or null when lines carry different GST rates. */
        get uniformGstRate() {
            const rates = new Set(this.cart.map((row) => Number(row.gst_rate)));
            return rates.size === 1 ? [...rates][0] : null;
        },

        taxLabel(tax) {
            const rate = this.uniformGstRate;
            if (rate === null) return tax;
            return `${tax} (${tax === 'IGST' ? rate : rate / 2}%)`;
        },

        inr,

        filteredCatalog() {
            const query = this.search.toLowerCase().trim();
            const available = this.catalog.filter((item) => !this.inCart(item));
            if (!query) return available.slice(0, 12);
            return available.filter((item) =>
                item.name.toLowerCase().includes(query)
                || item.item_code.toLowerCase().includes(query)
                || (item.barcode ?? '').toLowerCase().includes(query)
                || (item.huid ?? '').toLowerCase().includes(query));
        },

        inCart(item) {
            return this.cart.some((row) => row.inventory_item_id === item.id);
        },

        addFirstMatch() {
            const [first] = this.filteredCatalog();
            if (first) {
                this.addItem(first);
                this.search = '';
            }
        },

        addItem(item) {
            if (this.inCart(item)) return;
            this.cart.push({
                uid: nextUid++,
                inventory_item_id: item.id,
                product_name: item.name,
                metal_type: item.metal_type,
                purity: item.purity,
                gross_weight: item.gross_weight,
                stone_weight: item.stone_weight,
                net_weight: item.net_weight,
                metal_rate: item.metal_rate,
                making_charge_type: item.making_charge_type,
                making_charge_rate: item.making_charge_rate,
                wastage_pct: item.wastage_pct,
                stone_charge: item.stone_charge,
                diamond_charge: item.diamond_charge,
                hallmark_charge: item.hallmark_charge,
                other_charge: item.other_charge,
                discount: 0,
                gst_rate: item.gst_rate,
            });
        },

        addCustomItem() {
            this.cart.push({
                uid: nextUid++,
                inventory_item_id: null,
                product_name: 'Custom 22K Gold Jewellery',
                metal_type: 'Gold',
                purity: '22K',
                gross_weight: 10,
                stone_weight: 0,
                net_weight: 10,
                metal_rate: customItemRate || '', // blank, not a fake ₹0, when no 22K rate is approved
                making_charge_type: 'per_gram',
                making_charge_rate: 600,
                wastage_pct: 0,
                stone_charge: 0,
                diamond_charge: 0,
                hallmark_charge: 45,
                other_charge: 0,
                discount: 0,
                gst_rate: 3,
            });
        },

        removeRow(uid) {
            this.cart = this.cart.filter((row) => row.uid !== uid);
            if (this.cart.length === 0) this.paidTouched = false;
        },

        syncNetWeight(row) {
            const net = Number(row.gross_weight || 0) - Number(row.stone_weight || 0);
            row.net_weight = Math.max(0, Math.round(net * 1000) / 1000);
        },

        /** Paid amount follows the bill until the cashier types their own figure. */
        syncPaid() {
            if (!this.paidTouched) this.paidAmount = this.totals.grand_total;
        },

        scheduleVerify() {
            clearTimeout(verifyTimer);
            inFlight?.abort();
            inFlight = null;
            if (this.cart.length === 0) {
                this.server = { state: 'idle', totals: null };
                return;
            }
            this.server = { state: 'pending', totals: null };
            verifyTimer = setTimeout(() => this.verify(), VERIFY_DELAY_MS);
        },

        async verify() {
            const controller = new AbortController();
            inFlight = controller;
            const local = calculateInvoice(this.cart, this.options());

            try {
                const response = await fetch(calculateUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body: JSON.stringify({ items: this.cart.map(this.payloadItem), ...this.options() }),
                    signal: controller.signal,
                });
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const totals = await response.json();
                if (inFlight !== controller) return;

                const matches = Math.abs(totals.grand_total - local.grand_total) < 0.005;
                this.server = { state: matches ? 'match' : 'differs', totals };
                this.syncPaid();
            } catch (error) {
                if (error.name === 'AbortError' || inFlight !== controller) return;
                this.server = { state: 'error', totals: null };
            }
        },

        payloadItem(row) {
            return Object.fromEntries(ITEM_FIELDS.map((field) => [field, row[field] ?? '']));
        },
    };
}
