/**
 * The point-of-sale screen.
 *
 * Kept in its own file rather than inline on the page: the till has a lot of
 * moving parts (the cart, the discount, the VAT switch, the change) and it is
 * easier to read, test and change here.
 *
 * Registered as an Alpine component in resources/js/app.js, so the page opens
 * with x-data="pos(...)". The only argument is the small config object the
 * controller sends: the products, customers, categories and VAT settings.
 *
 * @param {object} config
 * @returns {object}
 */
export default function pos(config = {}) {
    return {
        // Data handed over by the server --------------------------------
        products: config.products ?? [],
        customers: config.customers ?? [],
        categories: config.categories ?? [],
        vatRegistered: Boolean(config.vatRegistered),
        vatRate: Number(config.vatRate ?? 16),

        // Screen state --------------------------------------------------
        search: '',
        category: '',
        items: [],
        customerId: '',
        customerQuery: '',
        customerOpen: false,
        payment: 'cash',
        // The switch starts on whenever the shop is VAT-registered, but the
        // cashier can turn it off for a sale that should not carry VAT.
        applyVat: Boolean(config.vatRegistered),
        discountType: 'none',
        discountValue: '',
        amountPaid: '',
        notes: '',

        /**
         * Put the cursor in the search box so a barcode scanner or the keyboard
         * can start ringing items up straight away.
         */
        init() {
            this.$nextTick(() => {
                if (this.$refs.search) {
                    this.$refs.search.focus();
                }
            });
        },

        // The product grid, narrowed by the category chips and the search box.
        get filteredProducts() {
            const term = this.search.trim().toLowerCase();

            return this.products.filter((product) => {
                if (this.category !== '' && String(product.category_id) !== String(this.category)) {
                    return false;
                }

                if (term === '') {
                    return true;
                }

                const haystack = (product.name + ' ' + product.sku + ' ' + (product.barcode || '')).toLowerCase();

                return haystack.includes(term);
            });
        },

        get filteredCustomers() {
            const term = this.customerQuery.trim().toLowerCase();

            if (term === '') {
                return this.customers;
            }

            return this.customers.filter((customer) =>
                (customer.name + ' ' + customer.phone).toLowerCase().includes(term),
            );
        },

        get selectedCustomer() {
            return this.customers.find((customer) => String(customer.id) === String(this.customerId)) || null;
        },

        // Cart maths ----------------------------------------------------
        get itemCount() {
            return this.items.reduce((sum, item) => sum + item.quantity, 0);
        },

        get subtotal() {
            return this.items.reduce((sum, item) => sum + item.price * item.quantity, 0);
        },

        get discount() {
            const value = Number(this.discountValue || 0);

            if (this.discountType === 'percent') {
                return (Math.min(Math.max(value, 0), 100) / 100) * this.subtotal;
            }

            if (this.discountType === 'fixed') {
                return Math.min(Math.max(value, 0), this.subtotal);
            }

            return 0;
        },

        // What VAT is charged on: the basket less any discount.
        get taxable() {
            return Math.max(this.subtotal - this.discount, 0);
        },

        get vat() {
            if (! this.vatRegistered || ! this.applyVat) {
                return 0;
            }

            return (this.taxable * this.vatRate) / 100;
        },

        get total() {
            return this.taxable + this.vat;
        },

        get paid() {
            return Number(this.amountPaid || 0);
        },

        get change() {
            if (this.payment !== 'cash') {
                return 0;
            }

            return Math.max(this.paid - this.total, 0);
        },

        get shortfall() {
            if (this.payment !== 'cash') {
                return 0;
            }

            return Math.max(this.total - this.paid, 0);
        },

        get needsCustomer() {
            return this.payment === 'credit';
        },

        /**
         * Whether the "Complete sale" button should work. Mirrors the rules the
         * server enforces, so the shopkeeper is told before the round trip.
         */
        get canComplete() {
            if (this.items.length === 0) {
                return false;
            }

            if (this.needsCustomer && this.customerId === '') {
                return false;
            }

            if (this.payment === 'cash' && this.paid < this.total) {
                return false;
            }

            return true;
        },

        // Helpers -------------------------------------------------------
        money(value) {
            return 'KSh ' + Number(value || 0).toLocaleString('en-KE', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        },

        lineTotal(item) {
            return item.price * item.quantity;
        },

        // Cart actions --------------------------------------------------
        addProduct(product) {
            if (product.stock <= 0) {
                return;
            }

            const line = this.items.find((item) => item.product_id === product.id);

            if (line) {
                if (line.quantity < product.stock) {
                    line.quantity += 1;
                }

                return;
            }

            this.items.push({
                product_id: product.id,
                name: product.name,
                price: product.price,
                stock: product.stock,
                quantity: 1,
            });
        },

        increment(item) {
            if (item.quantity < item.stock) {
                item.quantity += 1;
            }
        },

        decrement(item) {
            if (item.quantity > 1) {
                item.quantity -= 1;
            } else {
                this.removeItem(item);
            }
        },

        removeItem(item) {
            this.items = this.items.filter((line) => line !== item);
        },

        /**
         * Add the first product the search box is showing.
         *
         * This is what makes a barcode scanner work: scan, Enter, and the item
         * lands in the cart without anyone touching the mouse.
         */
        addFirstResult() {
            const first = this.filteredProducts.find((product) => product.stock > 0);

            if (first) {
                this.addProduct(first);
                this.search = '';
            }
        },

        // Customer picker ----------------------------------------------
        chooseCustomer(customer) {
            this.customerId = String(customer.id);
            this.customerQuery = customer.name;
            this.customerOpen = false;
        },

        clearCustomer() {
            this.customerId = '';
            this.customerQuery = '';
            this.customerOpen = false;
        },

        setPayment(method) {
            this.payment = method;

            if (method !== 'cash') {
                this.amountPaid = '';
            }
        },

        // Keyboard shortcuts -------------------------------------------
        focusSearch() {
            if (this.$refs.search) {
                this.$refs.search.focus();
            }
        },

        submit() {
            if (! this.canComplete) {
                return;
            }

            document.getElementById('pos-form').requestSubmit();
        },
    };
}
