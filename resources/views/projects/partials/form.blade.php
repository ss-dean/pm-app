@php
    $isEdit = ($mode ?? 'create') === 'edit';
    $initialKey = old('key', $project?->key ?? '');
    $initialName = old('name', $project?->name ?? '');
    $initialObjective = old('objective', $project?->objective ?? '');
    $initialTeamSize = (int) old('team_size', $project?->team_size ?? 5);
    $initialDurationWeeks = (int) old('duration_weeks', $project?->duration_weeks ?? 6);
    $initialExternal = (string) old('external_customer', $project ? ($project->external_customer ? '1' : '0') : '0');
    $initialContract = (string) old('has_signed_contract', $project ? ($project->has_signed_contract ? '1' : '0') : '0');
    $initialCriticality = old('criticality', $project?->criticality->value ?? \App\Enums\Criticality::Low->value);
    $initialSuggested = $suggestion['profile']->value;
    $initialSuggestedLabel = $suggestion['profile']->label();
    $initialReason = $suggestion['reason'];
    $initialSelected = old('profile', $project?->profile->value ?? $initialSuggested);
    $initialOverridden = $initialSelected !== $initialSuggested;
@endphp

<div
    x-data="{
        suggestUrl: @js(route('projects.suggest')),
        teamSize: @js($initialTeamSize),
        durationWeeks: @js($initialDurationWeeks),
        externalCustomer: @js($initialExternal),
        hasSignedContract: @js($initialContract),
        criticality: @js($initialCriticality),
        suggestedProfile: @js($initialSuggested),
        suggestedLabel: @js($initialSuggestedLabel),
        reason: @js($initialReason),
        selectedProfile: @js($initialSelected),
        hasManualOverride: @js($initialOverridden),
        loading: false,
        suggestError: '',
        debounceTimer: null,
        badgeClassesFor(profile) {
            if (profile === 'formal') {
                return 'bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE]';
            }
            if (profile === 'lite') {
                return 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]';
            }
            return 'bg-[#F3F4F6] text-[#4B5563] border border-[#E5E7EB]';
        },
        get isOverridden() {
            return this.selectedProfile !== this.suggestedProfile;
        },
        onProfileChanged() {
            this.hasManualOverride = this.selectedProfile !== this.suggestedProfile;
        },
        acceptSuggestion() {
            this.selectedProfile = this.suggestedProfile;
            this.hasManualOverride = false;
        },
        scheduleSuggest() {
            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => this.fetchSuggestion(), 200);
        },
        async fetchSuggestion() {
            const team = parseInt(this.teamSize, 10);
            const duration = parseInt(this.durationWeeks, 10);
            if (!team || team < 1 || team > 50 || !duration || duration < 1 || duration > 52) {
                return;
            }

            this.loading = true;
            this.suggestError = '';

            try {
                const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') ?? '';
                const response = await fetch(this.suggestUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        team_size: team,
                        duration_weeks: duration,
                        external_customer: this.externalCustomer === '1',
                        has_signed_contract: this.hasSignedContract === '1',
                        criticality: this.criticality,
                    }),
                });

                if (!response.ok) {
                    this.suggestError = 'Could not refresh suggestion.';
                    return;
                }

                const data = await response.json();
                this.suggestedProfile = data.profile;
                this.suggestedLabel = data.label;
                this.reason = data.reason;

                if (!this.hasManualOverride) {
                    this.selectedProfile = data.profile;
                }
            } catch (error) {
                this.suggestError = 'Could not refresh suggestion.';
            } finally {
                this.loading = false;
            }
        }
    }"
    class="space-y-6"
>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <section class="lg:col-span-2 bg-surface border border-border rounded-lg p-6 shadow-[0_1px_2px_rgba(17,24,39,0.06)] space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="flex flex-col gap-1">
                    <label for="key" class="text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">
                        Key (3–6 uppercase)
                    </label>
                    @if ($isEdit)
                        <input
                            id="key"
                            type="text"
                            value="{{ $project->key }}"
                            disabled
                            readonly
                            class="px-3 py-2 rounded-md border border-border bg-surface-subtle font-mono text-xs font-medium text-text-secondary uppercase cursor-not-allowed"
                        />
                        <p class="text-xs text-text-secondary">Key cannot be changed after creation.</p>
                    @else
                        <input
                            id="key"
                            name="key"
                            type="text"
                            value="{{ $initialKey }}"
                            maxlength="6"
                            required
                            placeholder="TMP"
                            class="px-3 py-2 rounded-md border border-border-strong bg-surface font-mono text-xs font-medium text-text-primary uppercase placeholder:text-text-muted focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 focus:border-primary"
                        />
                        <x-input-error :messages="$errors->get('key')" class="mt-1" />
                    @endif
                </div>

                <div class="md:col-span-2 flex flex-col gap-1">
                    <label for="name" class="text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">
                        Name
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ $initialName }}"
                        maxlength="255"
                        required
                        placeholder="Treasury Modernization"
                        class="px-3 py-2 rounded-md border border-border-strong bg-surface text-sm text-text-primary placeholder:text-text-muted focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 focus:border-primary"
                    />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
            </div>

            <div class="flex flex-col gap-1">
                <label for="objective" class="text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">
                    Objective
                </label>
                <textarea
                    id="objective"
                    name="objective"
                    rows="4"
                    placeholder="Describe the project goal, scope, and delivery constraints."
                    class="px-3 py-2 rounded-md border border-border-strong bg-surface text-sm text-text-primary placeholder:text-text-muted focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 focus:border-primary"
                >{{ $initialObjective }}</textarea>
                <x-input-error :messages="$errors->get('objective')" class="mt-1" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="flex flex-col gap-1">
                    <label for="team_size" class="text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">
                        Team size
                    </label>
                    <input
                        id="team_size"
                        name="team_size"
                        type="number"
                        min="1"
                        max="50"
                        required
                        x-model="teamSize"
                        @input="scheduleSuggest()"
                        @change="scheduleSuggest()"
                        class="px-3 py-2 rounded-md border border-border-strong bg-surface text-sm text-text-primary tabular-nums focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 focus:border-primary"
                    />
                    <x-input-error :messages="$errors->get('team_size')" class="mt-1" />
                </div>

                <div class="flex flex-col gap-1">
                    <label for="duration_weeks" class="text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">
                        Duration weeks
                    </label>
                    <input
                        id="duration_weeks"
                        name="duration_weeks"
                        type="number"
                        min="1"
                        max="52"
                        required
                        x-model="durationWeeks"
                        @input="scheduleSuggest()"
                        @change="scheduleSuggest()"
                        class="px-3 py-2 rounded-md border border-border-strong bg-surface text-sm text-text-primary tabular-nums focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 focus:border-primary"
                    />
                    <x-input-error :messages="$errors->get('duration_weeks')" class="mt-1" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-1">
                <fieldset class="flex flex-col gap-1.5">
                    <legend class="text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">
                        External customer
                    </legend>
                    <div class="flex items-center gap-2">
                        <label
                            :class="externalCustomer === '1' ? 'border-primary bg-primary-subtle text-primary font-medium' : 'border-border bg-surface text-text-primary'"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md border text-sm cursor-pointer transition-colors duration-150"
                        >
                            <input
                                type="radio"
                                name="external_customer"
                                value="1"
                                x-model="externalCustomer"
                                @change="scheduleSuggest()"
                                class="text-primary focus:ring-primary"
                            />
                            <span>Yes</span>
                        </label>
                        <label
                            :class="externalCustomer === '0' ? 'border-primary bg-primary-subtle text-primary font-medium' : 'border-border bg-surface text-text-primary'"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md border text-sm cursor-pointer transition-colors duration-150"
                        >
                            <input
                                type="radio"
                                name="external_customer"
                                value="0"
                                x-model="externalCustomer"
                                @change="scheduleSuggest()"
                                class="text-primary focus:ring-primary"
                            />
                            <span>No</span>
                        </label>
                    </div>
                    <x-input-error :messages="$errors->get('external_customer')" class="mt-1" />
                </fieldset>

                <fieldset class="flex flex-col gap-1.5">
                    <legend class="text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">
                        Contract
                    </legend>
                    <div class="flex items-center gap-2">
                        <label
                            :class="hasSignedContract === '1' ? 'border-primary bg-primary-subtle text-primary font-medium' : 'border-border bg-surface text-text-primary'"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md border text-sm cursor-pointer transition-colors duration-150"
                        >
                            <input
                                type="radio"
                                name="has_signed_contract"
                                value="1"
                                x-model="hasSignedContract"
                                @change="scheduleSuggest()"
                                class="text-primary focus:ring-primary"
                            />
                            <span>Yes</span>
                        </label>
                        <label
                            :class="hasSignedContract === '0' ? 'border-primary bg-primary-subtle text-primary font-medium' : 'border-border bg-surface text-text-primary'"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md border text-sm cursor-pointer transition-colors duration-150"
                        >
                            <input
                                type="radio"
                                name="has_signed_contract"
                                value="0"
                                x-model="hasSignedContract"
                                @change="scheduleSuggest()"
                                class="text-primary focus:ring-primary"
                            />
                            <span>No</span>
                        </label>
                    </div>
                    <x-input-error :messages="$errors->get('has_signed_contract')" class="mt-1" />
                </fieldset>

                <div class="flex flex-col gap-1">
                    <label for="criticality" class="text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">
                        Criticality
                    </label>
                    <select
                        id="criticality"
                        name="criticality"
                        x-model="criticality"
                        @change="scheduleSuggest()"
                        class="px-3 py-2 rounded-md border border-border-strong bg-surface text-sm text-text-primary focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 focus:border-primary"
                    >
                        @foreach (\App\Enums\Criticality::cases() as $level)
                            <option value="{{ $level->value }}" @selected($initialCriticality === $level->value)>
                                {{ $level->label() }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('criticality')" class="mt-1" />
                </div>
            </div>
        </section>

        <aside
            class="lg:sticky lg:top-6 border border-border rounded-lg p-6 shadow-[0_1px_2px_rgba(17,24,39,0.06)] space-y-4"
            style="background: linear-gradient(135deg, rgba(239, 246, 255, 0.06) 0%, rgba(224, 242, 254, 0.06) 100%), #FFFFFF;"
        >
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">
                    Suggested profile
                </span>
                <span x-show="loading" x-cloak class="text-xs text-text-muted">Updating…</span>
            </div>

            <div>
                <span
                    class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold"
                    :class="badgeClassesFor(suggestedProfile)"
                    x-text="suggestedLabel"
                >{{ $initialSuggestedLabel }}</span>
            </div>

            <p class="text-sm font-medium text-text-primary" x-text="reason">{{ $initialReason }}</p>

            <p x-show="suggestError" x-cloak class="text-xs text-danger-text" x-text="suggestError"></p>

            <div class="pt-4 border-t border-border space-y-3">
                <button
                    type="button"
                    @click="acceptSuggestion()"
                    class="w-full inline-flex items-center justify-center px-4 py-2 rounded-md border border-border-strong bg-surface text-sm font-medium text-text-primary hover:bg-surface-subtle focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors duration-150"
                >
                    Accept suggestion
                </button>

                <div class="flex flex-col gap-1">
                    <label for="profile" class="text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">
                        Change profile
                    </label>
                    <select
                        id="profile"
                        name="profile"
                        x-model="selectedProfile"
                        @change="onProfileChanged()"
                        class="w-full px-3 py-2 rounded-md border border-border-strong bg-surface text-sm text-text-primary focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 focus:border-primary"
                    >
                        @foreach (\App\Enums\Profile::cases() as $profileCase)
                            <option value="{{ $profileCase->value }}" @selected($initialSelected === $profileCase->value)>
                                {{ $profileCase->label() }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('profile')" class="mt-1" />
                </div>

                <p
                    x-show="isOverridden"
                    x-cloak
                    class="text-xs font-medium text-warning-text bg-warning-subtle px-2.5 py-1.5 rounded-md"
                >
                    Overridden — suggestion was <span x-text="suggestedLabel">{{ $initialSuggestedLabel }}</span>
                </p>

                <p
                    x-show="selectedProfile === 'lite'"
                    x-cloak
                    class="text-xs text-text-secondary bg-surface-subtle px-2.5 py-1.5 rounded-md"
                >
                    Sprints hidden for Lite profile.
                </p>
            </div>
        </aside>
    </div>

    <div class="pt-4 border-t border-border flex items-center justify-end gap-3">
        <a
            href="{{ $isEdit ? route('projects.show', $project) : route('projects.index') }}"
            class="inline-flex items-center justify-center px-4 py-2 rounded-md border border-border-strong bg-surface text-sm font-medium text-text-primary hover:bg-surface-subtle focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors duration-150"
        >
            Cancel
        </a>
        <button
            type="submit"
            class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-primary hover:bg-primary-hover text-sm font-medium text-white focus:outline-none focus:ring-2 focus:ring-primary-hover focus:ring-offset-2 transition-colors duration-150"
        >
            {{ $isEdit ? 'Save changes' : 'Create project' }}
        </button>
    </div>
</div>
