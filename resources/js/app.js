import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('overlayDialog', () => ({
    open: false,
    previousFocus: null,

    show() {
        this.previousFocus = document.activeElement;
        this.open = true;
        document.body.classList.add('overflow-hidden');
        this.$nextTick(() => this.$refs.dialog.focus());
    },

    close() {
        if (!this.open) {
            return;
        }

        this.open = false;
        document.body.classList.remove('overflow-hidden');
        this.$nextTick(() => this.previousFocus?.focus());
    },

    trapFocus(event) {
        if (event.key !== 'Tab') {
            return;
        }

        const elements = [...this.$refs.dialog.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
        )].filter((element) => element.offsetParent !== null);
        const firstElement = elements[0];
        const lastElement = elements.at(-1);

        if (!firstElement || !lastElement) {
            event.preventDefault();
            this.$refs.dialog.focus();

            return;
        }

        if (event.shiftKey && (document.activeElement === firstElement || document.activeElement === this.$refs.dialog)) {
            event.preventDefault();
            lastElement.focus();
        } else if (!event.shiftKey && document.activeElement === lastElement) {
            event.preventDefault();
            firstElement.focus();
        }
    },
}));

Alpine.data('toastNotifications', () => ({
    message: '',
    type: 'success',
    visible: false,
    timeout: null,

    show(detail) {
        window.clearTimeout(this.timeout);
        this.message = detail.message ?? '';
        this.type = detail.type ?? 'success';
        this.visible = true;
        this.timeout = window.setTimeout(() => {
            this.visible = false;
        }, 4000);
    },

    close() {
        window.clearTimeout(this.timeout);
        this.visible = false;
    },
}));

Alpine.store('rentalPhotoUpload', {
    selectedPhotos: [],
    photoUploadError: '',

    async processSelection(event) {
        const files = [...event.target.files];
        event.target.value = '';
        this.photoUploadError = '';

        if (this.selectedPhotos.length + files.length > 4) {
            this.photoUploadError = 'Foto maksimal empat file.';
            return;
        }

        try {
            for (const file of files) {
                if (!file.type.startsWith('image/')) {
                    throw new Error('Pilih file gambar yang valid.');
                }

                const bitmap = await createImageBitmap(file);
                const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(bitmap.width * scale));
                canvas.height = Math.max(1, Math.round(bitmap.height * scale));
                const context = canvas.getContext('2d');
                if (!context) {
                    bitmap.close();
                    throw new Error('Foto gagal diproses di perangkat ini.');
                }
                context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                bitmap.close();

                const blob = await new Promise((resolve, reject) => {
                    canvas.toBlob((result) => {
                        if (result) {
                            resolve(result);
                        } else {
                            reject(new Error('Foto gagal diproses. Silakan pilih foto lain.'));
                        }
                    }, 'image/jpeg', 0.8);
                });
                const compressed = new File([blob], `foto-${Date.now()}-${this.selectedPhotos.length + 1}.jpg`, {
                    type: 'image/jpeg',
                });
                this.selectedPhotos.push({
                    id: crypto.randomUUID(),
                    file: compressed,
                    name: file.name,
                    preview: URL.createObjectURL(blob),
                });
                this.syncUploadInput();
            }
        } catch (error) {
            this.photoUploadError = error.message || 'Foto gagal diproses. Silakan coba lagi.';
            this.syncUploadInput();
        }
    },

    removePhoto(photoId) {
        const removed = this.selectedPhotos.find((photo) => photo.id === photoId);
        if (removed) {
            URL.revokeObjectURL(removed.preview);
        }
        this.selectedPhotos = this.selectedPhotos.filter((photo) => photo.id !== photoId);
        this.syncUploadInput();
    },

    syncUploadInput() {
        const transfer = new DataTransfer();
        this.selectedPhotos.forEach((photo) => transfer.items.add(photo.file));
        const uploadInput = document.querySelector('[data-rental-photo-input]');
        if (!uploadInput) {
            throw new Error('Kolom unggah foto tidak ditemukan.');
        }
        uploadInput.files = transfer.files;
    },
});

Alpine.data('rentalPhotoUpload', () => ({
    get selectedPhotos() {
        return Alpine.store('rentalPhotoUpload').selectedPhotos;
    },

    get photoUploadError() {
        return Alpine.store('rentalPhotoUpload').photoUploadError;
    },

    async processSelection(event) {
        await Alpine.store('rentalPhotoUpload').processSelection(event);
        this.$dispatch('rental-photos-updated', {
            count: Alpine.store('rentalPhotoUpload').selectedPhotos.length,
        });
    },

    removePhoto(photoId) {
        Alpine.store('rentalPhotoUpload').removePhoto(photoId);
        this.$dispatch('rental-photos-updated', {
            count: Alpine.store('rentalPhotoUpload').selectedPhotos.length,
        });
    },
}));

Alpine.data('rentalForm', () => ({
    customerSearchUrl: '',
    quickStoreUrl: '',
    itemSearchUrl: '',
    catalogItems: [],
    categories: [],
    selectedCategoryId: '',
    itemLoading: false,
    itemSearchSequence: 0,
    isAdmin: false,
    cashierDiscountPercent: 10,
    customerQuery: '',
    customerResults: [],
    selectedCustomer: null,
    customerSearchError: '',
    quickCustomerName: '',
    quickCustomerPhone: '',
    quickCustomerError: '',
    quickCustomerLoading: false,
    itemQuery: '',
    itemResults: [],
    itemSearchError: '',
    cart: [],
    durationDays: 1,
    startAt: '',
    discount: 0,
    depositAmount: 0,
    paymentAmount: 0,
    paymentMethod: 'cash',
    collateralType: 'ktp',
    collateralNote: '',
    activeStep: 1,
    consent: false,

    init() {
        this.customerSearchUrl = this.$el.dataset.customerSearchUrl;
        this.quickStoreUrl = this.$el.dataset.quickStoreUrl;
        this.itemSearchUrl = this.$el.dataset.itemSearchUrl;
        this.isAdmin = this.$el.dataset.isAdmin === 'true';
        this.cashierDiscountPercent = Number(this.$el.dataset.cashierDiscountPercent);
        const initialState = JSON.parse(this.$el.dataset.initialState || '{}');
        this.selectedCustomer = initialState.customer ?? null;
        this.cart = initialState.cart ?? [];
        this.durationDays = initialState.durationDays ?? 1;
        this.startAt = initialState.startAt ?? this.$el.dataset.startAt;
        this.discount = initialState.discount ?? 0;
        this.depositAmount = initialState.depositAmount ?? 0;
        this.paymentAmount = initialState.paymentAmount ?? 0;
        this.paymentMethod = initialState.paymentMethod ?? 'cash';
        this.collateralType = initialState.collateralType ?? 'ktp';
        this.collateralNote = initialState.collateralNote ?? '';
        this.catalogItems = initialState.catalogItems ?? [];
        this.categories = initialState.categories ?? [];
        this.itemResults = this.catalogItems;
        this.activeStep = this.selectedCustomer ? (this.cart.length ? 3 : 2) : 1;
    },

    async searchCustomers() {
        const query = this.customerQuery.trim();
        this.customerSearchError = '';

        if (query.length < 2) {
            this.customerResults = [];

            return;
        }

        try {
            const url = new URL(this.customerSearchUrl, window.location.origin);
            url.searchParams.set('q', query);
            const response = await fetch(url, { headers: { Accept: 'application/json' } });

            if (!response.ok) {
                throw new Error('Pencarian pelanggan gagal. Coba lagi.');
            }

            this.customerResults = (await response.json()).data;
        } catch (error) {
            this.customerSearchError = error.message || 'Pencarian pelanggan gagal. Coba lagi.';
            this.customerResults = [];
        }
    },

    selectCustomer(customer) {
        this.selectedCustomer = customer;
        this.customerQuery = '';
        this.customerResults = [];
        this.activeStep = 2;
    },

    async createCustomer() {
        if (this.quickCustomerLoading) {
            return;
        }

        this.quickCustomerLoading = true;
        this.quickCustomerError = '';

        try {
            const response = await fetch(this.quickStoreUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    name: this.quickCustomerName,
                    phone: this.quickCustomerPhone,
                }),
            });
            const result = await response.json();

            if (!response.ok) {
                const errors = Object.values(result.errors ?? {}).flat();
                throw new Error(errors.join(' ') || 'Pelanggan gagal ditambahkan.');
            }

            this.selectedCustomer = result.data;
            this.quickCustomerName = '';
            this.quickCustomerPhone = '';
            this.activeStep = 2;
            window.dispatchEvent(new CustomEvent('quick-customer-created'));
        } catch (error) {
            this.quickCustomerError = error.message || 'Pelanggan gagal ditambahkan. Coba lagi.';
        } finally {
            this.quickCustomerLoading = false;
        }
    },

    async searchItems() {
        const query = this.itemQuery.trim();
        this.itemSearchError = '';
        const requestSequence = ++this.itemSearchSequence;

        if (!query && !this.selectedCategoryId) {
            this.itemLoading = false;
            this.itemResults = this.catalogItems;
            return this.catalogItems;
        }

        this.itemLoading = true;

        try {
            const url = new URL(this.itemSearchUrl, window.location.origin);
            if (query) {
                url.searchParams.set('q', query);
            }
            if (this.selectedCategoryId) {
                url.searchParams.set('category_id', this.selectedCategoryId);
            }
            const response = await fetch(url, { headers: { Accept: 'application/json' } });

            if (!response.ok) {
                throw new Error('Pencarian alat gagal. Coba lagi.');
            }

            const result = await response.json();
            if (requestSequence === this.itemSearchSequence) {
                this.itemResults = result.data;
            }

            return result.data;
        } catch (error) {
            if (requestSequence === this.itemSearchSequence) {
                this.itemSearchError = error.message || 'Pencarian alat gagal. Coba lagi.';
                this.itemResults = [];
            }

            return [];
        } finally {
            if (requestSequence === this.itemSearchSequence) {
                this.itemLoading = false;
            }
        }
    },

    selectCategory(categoryId) {
        this.selectedCategoryId = categoryId;
        this.searchItems();
    },

    async addFirstResult() {
        const query = this.itemQuery.trim();
        const results = await this.searchItems();

        if (query === this.itemQuery.trim() && results.length) {
            this.addItem(results[0]);
        }
    },

    addItem(item) {
        const existing = this.cart.find((line) => line.id === item.id);

        if (item.available_qty < 1) {
            this.itemSearchError = 'Alat sedang tidak tersedia.';

            return;
        }

        if (existing) {
            if (existing.qty >= item.available_qty) {
                this.itemSearchError = `Stok ${item.name} yang tersedia hanya ${item.available_qty}.`;

                return;
            }

            existing.qty += 1;
        } else {
            this.cart.push({ ...item, qty: 1 });
        }

        this.itemSearchError = '';
        this.activeStep = 2;
    },

    updateQuantity(itemId, value) {
        const item = this.cart.find((line) => line.id === itemId);

        if (!item) {
            return;
        }

        item.qty = Math.max(1, Math.min(item.available_qty, Number(value) || 1));
    },

    decrementItem(itemId) {
        const item = this.cart.find((line) => line.id === itemId);
        if (item) {
            this.updateQuantity(itemId, item.qty - 1);
        }
    },

    incrementItem(itemId) {
        const item = this.cart.find((line) => line.id === itemId);
        if (item) {
            this.updateQuantity(itemId, item.qty + 1);
        }
    },

    removeItem(itemId) {
        this.cart = this.cart.filter((line) => line.id !== itemId);
        if (this.cart.length === 0) {
            this.activeStep = this.selectedCustomer ? 2 : 1;
        }
    },

    get totalQuantity() {
        return this.cart.reduce((total, item) => total + item.qty, 0);
    },

    get subtotal() {
        return this.cart.reduce((total, item) => total + item.daily_price * item.qty * this.durationDays, 0);
    },

    get maxDiscount() {
        return this.isAdmin ? this.subtotal : Math.floor(this.subtotal * this.cashierDiscountPercent / 100);
    },

    get grandTotal() {
        return this.invoiceTotal + (Number(this.depositAmount) || 0);
    },

    get invoiceTotal() {
        return Math.max(0, this.subtotal - Math.min(Number(this.discount) || 0, this.maxDiscount));
    },

    get changeAmount() {
        return this.paymentMethod === 'cash'
            ? Math.max(0, (Number(this.paymentAmount) || 0) - this.invoiceTotal)
            : 0;
    },

    get dueAt() {
        if (!this.startAt || !Number.isInteger(Number(this.durationDays)) || Number(this.durationDays) < 1) {
            return '';
        }

        const due = new Date(`${this.startAt}:00Z`);
        due.setUTCDate(due.getUTCDate() + Number(this.durationDays));

        return new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short',
            timeZone: 'UTC',
        }).format(due);
    },

    formatMoney(amount) {
        return `Rp ${new Intl.NumberFormat('id-ID').format(Number(amount) || 0)}`;
    },

    canSubmit() {
        const discount = Number(this.discount) || 0;
        const depositAmount = Number(this.depositAmount) || 0;
        const paymentAmount = Number(this.paymentAmount);

        return this.selectedCustomer !== null
            && this.cart.length > 0
            && Number.isInteger(Number(this.durationDays))
            && Number(this.durationDays) >= 1
            && Boolean(this.startAt)
            && discount >= 0
            && Number.isInteger(discount)
            && discount <= this.maxDiscount
            && depositAmount >= 0
            && Number.isInteger(depositAmount)
            && this.paymentAmount !== ''
            && Number.isInteger(paymentAmount)
            && paymentAmount >= 0
            && this.photoCount >= 1
            && this.consent
            && (this.paymentMethod === 'cash' || paymentAmount <= this.invoiceTotal);
    },
}));

Alpine.data('rentalGallery', () => ({
    activePhoto: null,

    open(photo) {
        this.activePhoto = photo;
        this.$nextTick(() => this.$refs.lightbox?.focus());
    },

    close() {
        this.activePhoto = null;
    },
}));

document.addEventListener('keydown', (event) => {
    const target = event.target;
    const isEditing = target instanceof HTMLElement
        && (target.isContentEditable || ['INPUT', 'SELECT', 'TEXTAREA'].includes(target.tagName));

    if (event.key === '/' && !event.altKey && !event.ctrlKey && !event.metaKey && !isEditing) {
        event.preventDefault();
        (document.getElementById('item-search') ?? document.getElementById('global-search'))?.focus();
    }
});

Alpine.start();
