export default function cart({ locale = 'id' } = {}) {
    return {
        locale,
        items: [],
        catatan: '',
        metodeBayar: 'tunai',

        get total() {
            return this.items.reduce((sum, item) => sum + item.price * item.qty, 0);
        },

        format(value) {
            const number = new Intl.NumberFormat(this.locale === 'en' ? 'en-US' : 'id-ID').format(value);

            return this.locale === 'en' ? `IDR ${number}` : `Rp${number}`;
        },

        add(menu) {
            if (menu.stock <= 0) {
                return;
            }

            const existing = this.items.find((item) => item.id === menu.id);

            if (existing) {
                existing.qty = Math.min(existing.qty + 1, existing.stock);

                return;
            }

            this.items.push({ ...menu, qty: 1 });
        },

        increment(item) {
            item.qty = Math.min(item.qty + 1, item.stock);
        },

        decrement(item) {
            item.qty = Math.max(item.qty - 1, 1);
        },

        remove(item) {
            this.items = this.items.filter((existing) => existing.id !== item.id);
        },

        isValid() {
            return this.items.length > 0
                && this.items.every((item) => item.qty >= 1 && item.qty <= item.stock);
        },
    };
}
