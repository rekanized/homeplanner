<div class="animate-in admin-page-shell" style="max-width: 1280px; margin: 0 auto; padding: 40px 24px;">
    <div class="flex-header" style="align-items: flex-end;">
        <div>
            <h1 style="font-size: 2rem; font-weight: 900; color: var(--text-main); font-family: var(--font-heading); margin-bottom: 8px;">{{ __('Registered Users') }}</h1>
            <p style="color: var(--text-muted); font-weight: 600; font-size: 14px; text-transform: uppercase; letter-spacing: 0.05em;">{{ __('Household member registration log') }}</p>
        </div>
        <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
            <button wire:click="openCreateModal" class="btn btn-primary" style="display: flex; align-items: center; gap: 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="16" x2="22" y1="11" y2="11"/></svg>
                {{ __('Create Manual User') }}
            </button>
            <div style="background: var(--bg-card); padding: 12px 20px; border-radius: 16px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm);">
                <span style="font-size: 11px; font-weight: 800; color: var(--text-muted); text-transform: uppercase;">{{ __('Total Members:') }}</span>
                <span style="font-size: 18px; font-weight: 900; color: var(--primary); margin-left: 8px;">{{ $users->count() }}</span>
            </div>
        </div>
    </div>

    @if (session()->has('message'))
        <div style="background: var(--success-soft); color: var(--success); padding: 16px; border-radius: 16px; margin-bottom: 24px; font-weight: 700; font-size: 14px; border: 1px solid var(--success);">
            {{ session('message') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div style="background: var(--danger-soft); color: var(--danger); padding: 16px; border-radius: 16px; margin-bottom: 24px; font-weight: 700; font-size: 14px; border: 1px solid var(--danger);">
            {{ session('error') }}
        </div>
    @endif

    <div class="card user-list-card" style="overflow: hidden;">
        <table class="responsive-table user-list-table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: var(--bg-input); border-bottom: 2px solid var(--border-color);">
                    <th style="padding: 16px 24px; text-align: left; font-size: 11px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em;">{{ __('Member') }}</th>
                    <th style="padding: 16px 24px; text-align: left; font-size: 11px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em;">{{ __('Method') }}</th>
                    <th style="padding: 16px 24px; text-align: left; font-size: 11px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em;">{{ __('Joined Date') }}</th>
                    <th style="padding: 16px 24px; text-align: right; font-size: 11px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em;">{{ __('Account Role') }}</th>
                </tr>
            </thead>
            <tbody style="background: var(--bg-card);">
                @foreach($users as $user)
                    <tr wire:key="member-{{ $user->id }}" style="border-bottom: 1px solid var(--border-color); transition: background 0.2s ease;">
                        <td data-label="{{ __('Member') }}" style="padding: 20px 24px;">
                            <div style="display: flex; align-items: center; gap: 16px; min-width: 0; width: 100%;">
                                <div style="flex-shrink: 0; width: 44px; height: 44px; border-radius: 12px; overflow: hidden; background: var(--bg-input); border: 2px solid var(--border-color);">
                                    @if($user->avatar)
                                        <img src="{{ $user->avatar }}" alt="{{ $user->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                                    @else
                                        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 900; color: var(--primary);">
                                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                        </div>
                                    @endif
                                </div>
                                <div style="min-width: 0; overflow-wrap: anywhere;">
                                    <div style="font-size: 15px; font-weight: 800; color: var(--text-main);">{{ $user->name }}</div>
                                    <div style="font-size: 13px; font-weight: 600; color: var(--text-muted);">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td data-label="{{ __('Method') }}" style="padding: 20px 24px;">
                            @if($user->google_id)
                                <div style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 8px; background: var(--primary-soft); color: var(--primary); font-size: 11px; font-weight: 800; text-transform: uppercase;">
                                    {{ __('Google Auth') }}
                                </div>
                            @else
                                <div style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 8px; background: var(--bg-input); color: var(--text-muted); font-size: 11px; font-weight: 800; text-transform: uppercase; border: 1px solid var(--border-color);">
                                    {{ __('Manual') }}
                                </div>
                            @endif
                        </td>
                        <td data-label="{{ __('Joined Date') }}" style="padding: 20px 24px;">
                            <div class="user-joined-date">
                                <div style="font-size: 14px; font-weight: 700; color: var(--text-main);">{{ $user->created_at->translatedFormat('M j, Y') }}</div>
                                <div style="font-size: 12px; font-weight: 500; color: var(--text-muted);">{{ $user->created_at->format('H:i') }}</div>
                            </div>
                        </td>
                        <td class="user-role-cell" data-label="{{ __('Role') }}" style="padding: 20px 24px; text-align: right;">
                            <div class="user-role-actions" style="display: flex; align-items: center; justify-content: flex-end; gap: 16px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    @if(in_array($user->id, $masterUserIds, true))
                                        <span class="badge" style="background: var(--primary); color: white; border: none; font-weight: 900; box-shadow: 0 4px 10px var(--primary-soft);">{{ __('System Master') }}</span>
                                    @elseif($currentUserIsMaster)
                                        <!-- Interactive Role Toggle for Master -->
                                        <div style="display: flex; background: var(--bg-input); padding: 4px; border-radius: 100px; border: 1px solid var(--border-color); position: relative;">
                                            <button wire:click="setChildStatus({{ $user->id }}, false)" aria-pressed="{{ !$user->is_child ? 'true' : 'false' }}"
                                                    style="padding: 6px 14px; border-radius: 100px; border: none; cursor: pointer; font-size: 10px; font-weight: 900; text-transform: uppercase; transition: all 0.2s; 
                                                    {{ !$user->is_child ? 'background: white; color: var(--success); box-shadow: var(--shadow-sm);' : 'background: transparent; color: var(--text-muted);' }}">
                                                {{ __('Member') }}
                                            </button>
                                            <button wire:click="setChildStatus({{ $user->id }}, true)" aria-pressed="{{ $user->is_child ? 'true' : 'false' }}"
                                                    style="padding: 6px 14px; border-radius: 100px; border: none; cursor: pointer; font-size: 10px; font-weight: 900; text-transform: uppercase; transition: all 0.2s; 
                                                    {{ $user->is_child ? 'background: #6366f1; color: white; box-shadow: 0 4px 10px rgba(99, 102, 241, 0.3);' : 'background: transparent; color: var(--text-muted);' }}">
                                                {{ __('Child') }}
                                            </button>
                                        </div>
                                    @else
                                        <!-- Static Badge for others -->
                                        @if($user->is_child)
                                            <span style="display: inline-block; padding: 4px 12px; border-radius: 100px; background: #6366f120; color: #6366f1; font-size: 11px; font-weight: 800; text-transform: uppercase; border: 1px solid #6366f140;">{{ __('Child') }}</span>
                                        @else
                                            <span style="display: inline-block; padding: 4px 12px; border-radius: 100px; background: var(--success-soft); color: var(--success); font-size: 11px; font-weight: 800; text-transform: uppercase;">{{ __('Member') }}</span>
                                        @endif
                                    @endif
                                </div>

                                @if($user->is_child)
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span style="font-size: 9px; font-weight: 800; color: var(--text-muted); text-transform: uppercase;">{{ __('Goal:') }}</span>
                                    <input type="number" min="0" max="1000000" inputmode="numeric" required
                                           value="{{ $goalDrafts[$user->id] ?? $user->monthly_points_goal }}"
                                           aria-invalid="{{ $errors->has('goalDrafts.'.$user->id) ? 'true' : 'false' }}"
                                           wire:change="updateMonthlyGoal({{ $user->id }}, $event.target.value)"
                                           aria-label="{{ __('Monthly points goal for :name', ['name' => $user->name]) }}"
                                           style="width: 106px; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 4px 8px; font-size: 13px; font-weight: 800; color: var(--primary); outline: none; text-align: center;">
                                </div>
                                @endif

                                <div class="user-role-divider" style="width: 1px; height: 24px; background: var(--border-color); margin: 0 4px;"></div>

                                <div class="user-account-actions" style="display: flex; align-items: center; gap: 16px;">
                                    @if($user->id !== auth()->id() && (!in_array($user->id, $masterUserIds, true) || $currentUserIsMaster))
                                    <button wire:click="impersonate({{ $user->id }})"
                                            title="{{ __('Impersonate User') }}"
                                            style="background: none; border: none; cursor: pointer; color: var(--primary); opacity: 0.6; transition: opacity 0.2s;"
                                            onmouseover="this.style.opacity='1'"
                                            onmouseout="this.style.opacity='0.6'">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M12 11h.01"/><path d="M16 11h.01"/><path d="M8 11h.01"/></svg>
                                    </button>
                                    @endif

                                    @if($user->id !== auth()->id() && !in_array($user->id, $masterUserIds, true))
                                    <button wire:click="deleteUser({{ $user->id }})"
                                            wire:confirm="{{ __('Are you sure you want to remove this member? This will delete all their data logs.') }}"
                                            style="background: none; border: none; cursor: pointer; color: var(--danger); opacity: 0.6; transition: opacity 0.2s;"
                                            onmouseover="this.style.opacity='1'"
                                            onmouseout="this.style.opacity='0.6'">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                    </button>
                                    @endif
                                </div>
                            </div>
                            @error('goalDrafts.'.$user->id)
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Create Modal -->
    @if($showCreateModal)
    <template x-teleport="body" wire:key="modal-create-user">
        <div class="modal-overlay" @click.self="$wire.set('showCreateModal', false)" @keydown.escape.window="$wire.set('showCreateModal', false)">
            <div class="modal-content" role="dialog" aria-modal="true" aria-label="{{ __('Create Manual User') }}" style="max-width: 450px;">
                <div style="padding: 28px 32px 24px 32px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; background: var(--bg-input);">
                    <h3 style="font-size: 1.25rem; font-weight: 900; color: var(--text-main); font-family: var(--font-heading);">{{ __('Create Manual User') }}</h3>
                    <button type="button" @click="$wire.set('showCreateModal', false)" class="modal-close-button" aria-label="{{ __('Cancel') }}" style="background: var(--bg-card); border: 1px solid var(--border-color); width: 32px; height: 32px; border-radius: 50%; cursor: pointer; color: var(--text-muted); display: flex; align-items: center; justify-content: center; font-size: 18px;">×</button>
                </div>
                <form wire:submit.prevent="createUser" style="padding: 24px 32px 32px 32px; display: flex; flex-direction: column; gap: 20px;">
                    <div>
                        <label for="create-user-name" style="display: block; font-size: 11px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">{{ __('Full Name') }}</label>
                        <input id="create-user-name" type="text" wire:model="name" autocomplete="name" style="background: var(--bg-input); color: var(--text-main); border: 1px solid var(--border-color); padding: 12px 16px; border-radius: 12px; width: 100%; font-size: 14px; font-weight: 600;" placeholder="{{ __('E.g. Magnus Andersson') }}">
                        @error('name') <p style="font-size: 11px; color: var(--danger); margin-top: 4px; font-weight: 700;">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="create-user-email" style="display: block; font-size: 11px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">{{ __('Email Address') }}</label>
                        <input id="create-user-email" type="email" wire:model="email" autocomplete="email" style="background: var(--bg-input); color: var(--text-main); border: 1px solid var(--border-color); padding: 12px 16px; border-radius: 12px; width: 100%; font-size: 14px; font-weight: 600;" placeholder="{{ __('magnus@example.com') }}">
                        @error('email') <p style="font-size: 11px; color: var(--danger); margin-top: 4px; font-weight: 700;">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="create-user-password" style="display: block; font-size: 11px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">{{ __('Password') }}</label>
                        <input id="create-user-password" type="password" wire:model="password" autocomplete="new-password" style="background: var(--bg-input); color: var(--text-main); border: 1px solid var(--border-color); padding: 12px 16px; border-radius: 12px; width: 100%; font-size: 14px; font-weight: 600;" placeholder="{{ __('••••••••') }}">
                        @error('password') <p style="font-size: 11px; color: var(--danger); margin-top: 4px; font-weight: 700;">{{ $message }}</p> @enderror
                    </div>
                    <div style="display: flex; gap: 12px; margin-top: 8px;">
                        <button type="button" @click="$wire.set('showCreateModal', false)" class="btn" style="flex: 1; background: var(--bg-input); color: var(--text-main); border: 1px solid var(--border-color);">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary" style="flex: 2;">{{ __('Create Member') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

        <style>
            @keyframes slideUp {
                from { opacity: 0; transform: translateY(20px); }
                to { opacity: 1; transform: translateY(0); }
            }
        </style>
    @endif
</div>
