export default function cityAutocomplete() {
    return {
        query: '',
        suggestions: [],
        activeIndex: -1,
        open: false,
        loading: false,
        searchUrl: '',
        resolveUrl: '',
        countryInput: null,
        controller: null,
        requestId: 0,
        blurTimer: null,
        backoffUntil: 0,

        init() {
            this.searchUrl = this.$el.dataset.searchUrl ?? '';
            this.resolveUrl = this.$el.dataset.resolveUrl ?? '';
            this.countryInput = this.$el.dataset.countryInput ?? null;
            this.query = this.$refs.input.value ?? '';
        },

        get activeId() {
            return this.activeIndex >= 0
                ? `${this.$refs.list.id}-option-${this.activeIndex}`
                : null;
        },

        onFocus() {
            if (this.query.trim().length >= 2 && this.suggestions.length > 0) {
                this.open = true;
            }
        },

        queueClose() {
            window.clearTimeout(this.blurTimer);

            this.blurTimer = window.setTimeout(() => {
                this.close();
            }, 150);
        },

        close() {
            window.clearTimeout(this.blurTimer);
            this.abort();
            this.requestId += 1;
            this.loading = false;
            this.open = false;
            this.activeIndex = -1;
        },

        async search() {
            const query = this.query.trim();

            window.clearTimeout(this.blurTimer);

            if (query.length < 2) {
                this.abort();
                this.suggestions = [];
                this.loading = false;
                this.open = false;
                this.activeIndex = -1;

                return;
            }

            this.abort();

            // After a 429/503 the server asked us to slow down: back off for
            // a minute instead of firing a request per keystroke.
            if (Date.now() < this.backoffUntil) {
                this.suggestions = [];
                this.open = false;

                return;
            }

            this.controller = new AbortController();
            const requestId = ++this.requestId;

            this.suggestions = [];
            this.activeIndex = -1;
            this.open = true;
            this.loading = true;

            try {
                const response = await fetch(
                    `${this.searchUrl}?${new URLSearchParams({ q: query })}`,
                    {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                        signal: this.controller.signal,
                    },
                );

                if (response.status === 429 || response.status === 503) {
                    this.backoffUntil = Date.now() + 60000;
                }

                if (!response.ok) {
                    throw new Error('City search failed.');
                }

                const data = await response.json();

                if (requestId !== this.requestId) {
                    return;
                }

                this.suggestions = Array.isArray(data.suggestions) ? data.suggestions : [];
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                if (requestId === this.requestId) {
                    this.suggestions = [];
                    this.open = false;
                }
            } finally {
                if (requestId === this.requestId) {
                    this.loading = false;
                }
            }
        },

        abort() {
            if (this.controller) {
                this.controller.abort();
                this.controller = null;
            }
        },

        onKeydown(event) {
            if (event.key === 'ArrowDown') {
                if (this.suggestions.length === 0) {
                    return;
                }

                event.preventDefault();
                this.open = true;
                this.activeIndex = (this.activeIndex + 1) % this.suggestions.length;

                return;
            }

            if (event.key === 'ArrowUp') {
                if (this.suggestions.length === 0) {
                    return;
                }

                event.preventDefault();
                this.open = true;
                this.activeIndex = this.activeIndex <= 0
                    ? this.suggestions.length - 1
                    : this.activeIndex - 1;

                return;
            }

            if (event.key === 'Enter' && this.open && this.activeIndex >= 0) {
                const suggestion = this.suggestions[this.activeIndex];

                if (suggestion) {
                    event.preventDefault();
                    this.select(suggestion);
                }

                return;
            }

            if (event.key === 'Escape' && this.open) {
                event.preventDefault();
                this.close();
            }
        },

        async select(suggestion) {
            let city = suggestion.city;
            let country = suggestion.country;

            this.setInputValue(city ?? suggestion.label);
            this.suggestions = [];
            this.open = false;
            this.activeIndex = -1;

            if (!city && suggestion.id && this.resolveUrl && Date.now() >= this.backoffUntil) {
                this.loading = true;

                try {
                    const response = await fetch(
                        `${this.resolveUrl}?${new URLSearchParams({ id: suggestion.id })}`,
                        {
                            headers: { Accept: 'application/json' },
                            credentials: 'same-origin',
                        },
                    );

                    if (response.status === 429 || response.status === 503) {
                        this.backoffUntil = Date.now() + 60000;
                    }

                    if (response.ok) {
                        const data = await response.json();

                        city = data.location?.city ?? city;
                        country = data.location?.country ?? country;
                    }
                } catch {
                    // The typed label remains usable when place details are unavailable.
                } finally {
                    this.loading = false;
                }
            }

            if (city) {
                this.setInputValue(city);
            }

            if (country && this.countryInput) {
                this.setCountry(country);
            }

            this.$refs.input.dispatchEvent(new Event('change', { bubbles: true }));
            this.$refs.input.focus();
        },

        setInputValue(value) {
            this.query = value;
            this.$refs.input.value = value;
        },

        setCountry(country) {
            const form = this.$el.closest('form');
            const target = Array.from(form?.elements ?? [])
                .find((element) => element.name === this.countryInput);

            if (!target) {
                return;
            }

            target.value = country;
            target.dispatchEvent(new Event('input', { bubbles: true }));
            target.dispatchEvent(new Event('change', { bubbles: true }));
        },
    };
}
