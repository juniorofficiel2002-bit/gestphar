{{-- GESTPHAR_DELETE_MODAL_E03_E08 --}}

@if ($deletionConfirmationOpen || $bulkDeletionConfirmationOpen)

    @php
        $gpBulk = $bulkDeletionConfirmationOpen;
        $gpWord = $this->deletionConfirmationWord;
        $gpCount = $gpBulk ? count($bulkDeletionTargets) : 1;
    @endphp

    <div
        wire:key="gp-delete-confirmation-{{ $gpBulk ? 'bulk' : 'individual' }}"
        class="gp-delete-overlay"
        x-data="{
            busy: false,
            visible: false,

            blocked: true,
            remaining: 0,
            retryAfter: 0,
            statusReady: false,
            statusError: false,
            statusLoading: false,
            timer: null,
            deadline: 0,
            disposed: false,
            submissionError: false,

            init() {
                this.refreshPasswordStatus();

                this.timer = setInterval(() => {
                    if (this.disposed) return;
                    if (!this.blocked || !this.statusReady) return;

                    this.retryAfter = Math.max(
                        0,
                        Math.ceil(
                            (this.deadline - performance.now()) / 1000
                        )
                    );

                    if (
                        this.retryAfter === 0
                        && !this.statusLoading
                        && !this.statusError
                        && !this.busy
                    ) {
                        this.refreshPasswordStatus();
                    }
                }, 1000);
            },

            destroy() {
                this.disposed = true;

                if (this.timer !== null) {
                    clearInterval(this.timer);
                    this.timer = null;
                }

                this.clearFields();
            },

            async refreshPasswordStatus() {
                if (this.statusLoading || this.disposed) return;

                this.statusLoading = true;
                this.statusError = false;

                try {
                    const status =
                        await this.$wire.deletionPasswordStatus();

                    if (this.disposed) return;

                    if (
                        !status
                        || typeof status.blocked !== 'boolean'
                        || !Number.isInteger(status.remaining_attempts)
                        || !Number.isInteger(status.retry_after)
                        || status.remaining_attempts < 0
                        || status.retry_after < 0
                    ) {
                        throw new Error('Invalid status');
                    }

                    this.blocked = status.blocked;
                    this.remaining = status.remaining_attempts;
                    this.retryAfter = status.retry_after;

                    if (this.blocked) {
                        this.retryAfter = Math.max(
                            1,
                            this.retryAfter
                        );

                        this.clearFields();
                    }

                    this.deadline =
                        performance.now()
                        + this.retryAfter * 1000;

                    this.statusReady = true;

                } catch {
                    if (this.disposed) return;

                    this.blocked = true;
                    this.statusReady = false;
                    this.statusError = true;
                    this.clearFields();

                } finally {
                    this.statusLoading = false;
                }
            },

            formattedCountdown() {
                const minutes = Math.floor(
                    this.retryAfter / 60
                );

                const seconds = this.retryAfter % 60;

                return String(minutes).padStart(2, '0')
                    + ':'
                    + String(seconds).padStart(2, '0');
            },

            clearFields() {
                if (this.$refs.password) {
                    this.$refs.password.value = '';
                }

                if (this.$refs.confirmation) {
                    this.$refs.confirmation.value = '';
                }

                this.visible = false;
            },

            async submitDeletion() {
                if (
                    this.busy
                    || this.blocked
                    || !this.statusReady
                    || this.statusLoading
                    || this.disposed
                    || this.submissionError
                ) return;

                this.busy = true;

                try {
                    const password = this.$refs.password.value;
                    const confirmation = this.$refs.confirmation.value;

                    this.clearFields();

                    if ({{ $gpBulk ? 'true' : 'false' }}) {
                        await this.$wire.confirmBulkDeletion(
                            password,
                            confirmation
                        );
                    } else {
                        await this.$wire.confirmIndividualDeletion(
                            password,
                            confirmation
                        );
                    }
                } catch {
                    this.submissionError = true;
                    this.statusError = true;
                    this.blocked = true;
                    this.statusReady = false;

                } finally {
                    this.clearFields();

                    if (
                        !this.disposed
                        && this.$el.isConnected
                        && !this.submissionError
                    ) {
                        await this.refreshPasswordStatus();
                    }

                    this.busy = false;
                }
            },

            async cancelDeletion() {
                if (this.busy) return;

                this.clearFields();
                this.busy = true;

                try {
                    if ({{ $gpBulk ? 'true' : 'false' }}) {
                        await this.$wire.cancelBulkDeletionConfirmation();
                    } else {
                        await this.$wire.cancelDeletionConfirmation();
                    }
                } finally {
                    this.busy = false;
                }
            }
        }"
        x-init="$nextTick(() => $refs.password.focus())"
        x-on:keydown.escape.stop.prevent="cancelDeletion()"
    >

        <section
            class="gp-delete-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="gp-delete-title"
            aria-describedby="gp-delete-warning"
            x-trap.noscroll.inert="true"
        >

            <div class="gp-delete-icon">
                <x-heroicon-o-trash />
            </div>

            <h2 id="gp-delete-title">
                {{ $fr
                    ? 'Suppression définitive'
                    : 'Permanent deletion' }}
            </h2>

            <div class="gp-delete-target">

                @if ($gpBulk)

                    {{ $gpCount }}

                    {{ $fr
                        ? 'élément(s) sélectionné(s)'
                        : 'selected item(s)' }}

                @else

                    {{ $deletionTarget['title'] ?? '' }}

                @endif

            </div>

            <p
                id="gp-delete-warning"
                class="gp-delete-warning"
            >
                {{ $fr
                    ? 'Cette opération est irréversible. Les éléments supprimés ne pourront plus être restaurés.'
                    : 'This operation is irreversible. Deleted items cannot be restored.' }}
            </p>

            <form
                x-on:submit.prevent="submitDeletion()"
                autocomplete="off"
            >

                {{-- GESTPHAR_LOCKOUT_UI_F04 --}}

                <div class="gp-delete-rate-status">

                    <div
                        x-show="!statusReady && !statusError"
                        x-cloak
                        role="status"
                    >
                        {{ $fr
                            ? 'Vérification de la sécurité...'
                            : 'Checking security...' }}
                    </div>

                    <div
                        x-show="statusReady && !blocked"
                        x-cloak
                        class="gp-delete-attempts"
                        role="status"
                    >
                        {{ $fr
                            ? 'Tentatives restantes :'
                            : 'Remaining attempts:' }}

                        <strong x-text="remaining"></strong>
                    </div>

                    <div
                        x-show="statusReady && blocked"
                        x-cloak
                        class="gp-delete-lockout"
                    >

                        <strong role="status">
                            {{ $fr
                                ? 'Confirmation temporairement bloquée'
                                : 'Confirmation temporarily blocked' }}
                        </strong>

                        <span>
                            {{ $fr
                                ? 'Veuillez réessayer dans :'
                                : 'Please try again in:' }}
                        </span>

                        <strong
                            class="gp-delete-countdown"
                            x-text="formattedCountdown()"
                        ></strong>

                    </div>

                    <div
                        x-show="statusError && !submissionError"
                        x-cloak
                        class="gp-delete-lockout"
                        role="alert"
                    >

                        <span>
                            {{ $fr
                                ? 'Impossible de vérifier la sécurité.'
                                : 'Unable to verify security.' }}
                        </span>

                        <button
                            type="button"
                            x-on:click="refreshPasswordStatus()"
                            x-bind:disabled="statusLoading || busy"
                        >
                            {{ $fr ? 'Réessayer' : 'Retry' }}
                        </button>

                    </div>

                    <div
                        x-show="submissionError"
                        x-cloak
                        class="gp-delete-lockout"
                        role="alert"
                    >
                        {{ $fr
                            ? 'Le résultat de la dernière opération est incertain. Fermez cette fenêtre et actualisez la corbeille avant de réessayer.'
                            : 'The result of the last operation is uncertain. Close this window and refresh the trash before trying again.' }}
                    </div>

                </div>

                <fieldset x-bind:disabled="busy">

                    <label for="gp-delete-password">
                        {{ $fr
                            ? 'Mot de passe administrateur'
                            : 'Administrator password' }}
                    </label>

                    <div class="gp-delete-password-wrapper">

                        <input
                            id="gp-delete-password"
                            x-ref="password"
                            x-bind:disabled="blocked || !statusReady || statusLoading || busy || submissionError"
                            x-bind:type="visible ? 'text' : 'password'"
                            type="password"
                            autocomplete="current-password"
                            spellcheck="false"
                            autocapitalize="off"
                            required
                        />

                        <button
                            type="button"
                            class="gp-delete-password-toggle"
                            x-on:click="visible = !visible"
                            x-bind:disabled="blocked || !statusReady || statusLoading || busy || submissionError"
                            x-bind:aria-pressed="visible"
                        >

                            <span x-show="!visible">
                                {{ $fr ? 'Afficher' : 'Show' }}
                            </span>

                            <span x-show="visible" x-cloak>
                                {{ $fr ? 'Masquer' : 'Hide' }}
                            </span>

                        </button>

                    </div>

                    @error('password')
                        <p class="gp-delete-error" role="alert">
                            {{ $message }}
                        </p>
                    @enderror

                    <label for="gp-delete-confirmation">
                        {{ $fr
                            ? 'Saisissez le mot suivant :'
                            : 'Enter the following word:' }}

                        <strong>{{ $gpWord }}</strong>
                    </label>

                    <input
                        id="gp-delete-confirmation"
                        x-ref="confirmation"
                            x-bind:disabled="blocked || !statusReady || statusLoading || busy || submissionError"
                        type="text"
                        autocomplete="off"
                        autocapitalize="characters"
                        spellcheck="false"
                        required
                    />

                    @error('confirmation')
                        <p class="gp-delete-error" role="alert">
                            {{ $message }}
                        </p>
                    @enderror

                    @error('selection')
                        <p class="gp-delete-error" role="alert">
                            {{ $message }}
                        </p>
                    @enderror

                    <div class="gp-delete-storage-note">

                        <x-heroicon-o-shield-check />

                        <span>
                            {{ $fr
                                ? 'Les fichiers associés restent conservés dans le stockage.'
                                : 'Associated files remain preserved in storage.' }}
                        </span>

                    </div>

                    <div class="gp-delete-actions">

                        <button
                            type="button"
                            class="gp-delete-cancel"
                            x-on:click="cancelDeletion()"
                        >
                            {{ $fr ? 'Annuler' : 'Cancel' }}
                        </button>

                        <button
                            type="submit"
                            class="gp-delete-submit"
                            x-bind:disabled="busy || blocked || !statusReady || statusLoading || submissionError"
                        >

                            <span x-show="!busy">
                                {{ $fr
                                    ? 'Supprimer définitivement'
                                    : 'Delete permanently' }}
                            </span>

                            <span x-show="busy" x-cloak>
                                {{ $fr
                                    ? 'Traitement...'
                                    : 'Processing...' }}
                            </span>

                        </button>

                    </div>

                </fieldset>

                <p
                    class="gp-delete-progress"
                    x-show="busy"
                    x-cloak
                    role="status"
                    aria-live="polite"
                >
                    {{ $fr
                        ? 'Veuillez patienter...'
                        : 'Please wait...' }}
                </p>

            </form>

        </section>

    </div>

@endif