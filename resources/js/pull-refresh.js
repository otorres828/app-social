/**
 * Controla el gesto de deslizar para actualizar las pantallas.
 */

export function createPullRefresh() {
    return {
        distance: 0,
        refreshing: false,
        tracking: false,
        startX: 0,
        startY: 0,

        begin(event) {
            if (this.refreshing) return;
            this.cancel();
            if (event.touches.length !== 1 || window.scrollY > 0 ||
                event.target.closest('input, textarea, select, button, [role="dialog"]')) return;
            this.startX = event.touches[0].clientX;
            this.startY = event.touches[0].clientY;
            this.tracking = true;
        },

        move(event) {
            if (!this.tracking || this.refreshing) return;
            if (event.touches.length !== 1) {
                this.cancel();
                return;
            }
            const horizontal = event.touches[0].clientX - this.startX;
            const vertical = event.touches[0].clientY - this.startY;
            if (window.scrollY > 0 || vertical <= 0 || Math.abs(horizontal) > vertical) {
                this.cancel();
                return;
            }
            if (event.cancelable) event.preventDefault();
            this.distance = Math.min(vertical / 2, 96);
        },

        async finish() {
            if (!this.tracking || this.refreshing) return;
            const shouldRefresh = this.distance >= 64;
            this.tracking = false;
            if (!shouldRefresh) {
                this.distance = 0;
                return;
            }
            this.refreshing = true;
            this.distance = 56;
            try {
                await this.$wire.refreshData();
            } finally {
                this.refreshing = false;
                this.distance = 0;
            }
        },

        cancel() {
            this.tracking = false;
            if (!this.refreshing) this.distance = 0;
        },
    };
}
