@extends('layouts.app')

@section('title', __('messages.settings'))

@section('content')
<div class="max-w-5xl mx-auto px-4 py-8 sm:py-16">
    <div class="bg-white dark:bg-gray-800 p-4 sm:p-8 rounded-2xl sm:rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-slate-100 dark:border-gray-700 transition-colors duration-300">
        
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white mb-6">{{ __('messages.settings') }}</h1>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 sm:gap-8">
            
            <div class="md:col-span-1 space-y-2">
                <a href="{{ route('dashboard') }}" class="block px-4 py-2 text-sm text-gray-600 dark:text-gray-300 hover:bg-slate-50 dark:hover:bg-gray-700 rounded-lg transition">← {{ __('messages.dashboard') }}</a>
                <a href="{{ route('settings') }}" class="block px-4 py-2 text-sm bg-primary text-white rounded-lg font-bold shadow-md shadow-primary/20">{{ __('messages.general') }}</a>
            </div>

            <div class="md:col-span-3 space-y-6 sm:space-y-8">
                
                <!-- Informations actuelles + Photo -->
                <div class="bg-slate-50 dark:bg-gray-900 p-4 sm:p-6 rounded-2xl border border-slate-200 dark:border-gray-700 flex flex-col sm:flex-row items-center sm:items-start gap-4 transition-colors duration-300">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 bg-white dark:bg-gray-700 rounded-full overflow-hidden border-2 border-primary flex-shrink-0">
                        @if(Auth::user()->profile_photo_path)
                            <img src="{{ Storage::url(Auth::user()->profile_photo_path) }}" alt="Profil" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-primary font-bold text-xl sm:text-2xl">{{ substr(Auth::user()->name, 0, 1) }}</div>
                        @endif
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-4 text-sm w-full text-center sm:text-left">
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm">{{ __('messages.name') }} :</span>
                            <span class="font-bold text-slate-900 dark:text-white block">{{ Auth::user()->name }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm">{{ __('messages.email') }} :</span>
                            <span class="font-bold text-slate-900 dark:text-white block">{{ Auth::user()->email }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm">{{ __('messages.phone') }} :</span>
                            <span class="font-bold text-slate-900 dark:text-white block">{{ Auth::user()->phone ?? __('messages.not_provided') }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm">{{ __('messages.language') }} :</span>
                            <span class="font-bold text-slate-900 dark:text-white block">{{ Auth::user()->locale === 'fr' ? 'Français' : 'English' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Upload Photo -->
                <div class="bg-white dark:bg-gray-900 p-4 sm:p-6 rounded-2xl border border-slate-200 dark:border-gray-700 transition-colors duration-300">
                    <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white mb-4">{{ __('messages.profile_photo') }}</h2>
                    <form method="POST" action="{{ route('user-profile-photo.update') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-4 items-center">
                        @csrf
                        <label class="block w-full text-sm text-gray-500 dark:text-gray-400 cursor-pointer">
                            <span class="block mb-2 text-xs sm:text-sm font-medium">{{ __('messages.choose_file') }}</span>
                            <input type="file" name="profile_photo" accept="image/*" 
                                class="block w-full text-sm text-gray-500 dark:text-gray-400 
                                file:mr-4 file:py-2.5 file:px-4 
                                file:rounded-xl file:border-0 
                                file:text-sm file:font-bold 
                                file:bg-slate-100 file:text-slate-700 
                                dark:file:bg-gray-700 dark:file:text-white 
                                hover:file:bg-slate-200 dark:hover:file:bg-gray-600
                                transition cursor-pointer">
                        </label>
                        <button type="submit" class="bg-slate-800 dark:bg-primary text-white px-4 sm:px-6 py-2.5 rounded-xl font-bold hover:bg-slate-900 dark:hover:bg-secondary transition text-xs sm:text-sm w-full sm:w-auto shadow-sm">{{ __('messages.upload') }}</button>
                    </form>
                </div>

                <!-- Modifier Infos -->
                <div class="bg-white dark:bg-gray-900 p-4 sm:p-6 rounded-2xl border border-slate-200 dark:border-gray-700 transition-colors duration-300">
                    <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white mb-4">{{ __('messages.edit_info') }}</h2>
                    @if(session('status') === 'profile-updated')
                        <div class="bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 p-3 rounded-lg mb-4 text-sm">{{ __('messages.updated_success') }}</div>
                    @endif
                    <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-4">
                        @csrf @method('PUT')
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.full_name') }}</label>
                            <input type="text" name="name" value="{{ session('status') === 'profile-updated' ? '' : Auth::user()->name }}" placeholder="{{ __('messages.full_name') }}" class="w-full px-3 sm:px-4 py-3 bg-slate-50 dark:bg-gray-800 border border-slate-200 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-primary focus:border-primary outline-none dark:text-white text-sm transition">
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.email') }}</label>
                            <input type="email" name="email" value="{{ session('status') === 'profile-updated' ? '' : Auth::user()->email }}" placeholder="{{ __('messages.email') }}" class="w-full px-3 sm:px-4 py-3 bg-slate-50 dark:bg-gray-800 border border-slate-200 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-primary focus:border-primary outline-none dark:text-white text-sm transition">
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.phone') }}</label>
                            <input type="text" name="phone" value="{{ session('status') === 'profile-updated' ? '' : Auth::user()->phone }}" placeholder="+243..." class="w-full px-3 sm:px-4 py-3 bg-slate-50 dark:bg-gray-800 border border-slate-200 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-primary focus:border-primary outline-none dark:text-white text-sm transition">
                        </div>
                        <button type="submit" class="w-full sm:w-auto bg-primary text-white px-4 sm:px-6 py-2.5 rounded-xl font-bold hover:bg-secondary transition text-xs sm:text-sm shadow-md shadow-primary/30">{{ __('messages.save') }}</button>
                    </form>
                </div>

                <!-- Apparence & Langue -->
                <div class="bg-white dark:bg-gray-900 p-4 sm:p-6 rounded-2xl border border-slate-200 dark:border-gray-700 transition-colors duration-300">
                    <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white mb-4">{{ __('messages.appearance_language') }}</h2>
                    @if(session('status') === 'preferences-updated')
                        <div class="bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 p-3 rounded-lg mb-4 text-sm">{{ __('messages.updated_success') }}</div>
                    @endif
                    <form method="POST" action="{{ route('settings.preferences') }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.language') }}</label>
                                <select name="locale" class="w-full px-3 sm:px-4 py-3 bg-slate-50 dark:bg-gray-800 border border-slate-200 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-primary outline-none dark:text-white text-sm transition">
                                    <option value="fr" {{ Auth::user()->locale === 'fr' ? 'selected' : '' }}>Français</option>
                                    <option value="en" {{ Auth::user()->locale === 'en' ? 'selected' : '' }}>English</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.theme') }}</label>
                                <select name="theme" class="w-full px-3 sm:px-4 py-3 bg-slate-50 dark:bg-gray-800 border border-slate-200 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-primary outline-none dark:text-white text-sm transition">
                                    <option value="light" {{ Auth::user()->theme === 'light' ? 'selected' : '' }}>{{ __('messages.light') }}</option>
                                    <option value="dark" {{ Auth::user()->theme === 'dark' ? 'selected' : '' }}>{{ __('messages.dark') }}</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="w-full sm:w-auto bg-slate-800 dark:bg-primary text-white px-4 sm:px-6 py-2.5 rounded-xl font-bold hover:bg-slate-900 dark:hover:bg-secondary transition text-xs sm:text-sm shadow-sm">{{ __('messages.update_prefs') }}</button>
                    </form>
                </div>

                <!-- Mot de passe -->
                <div class="bg-white dark:bg-gray-900 p-4 sm:p-6 rounded-2xl border border-slate-200 dark:border-gray-700 transition-colors duration-300">
                    <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white mb-4">{{ __('messages.change_password') }}</h2>
                    @if(session('status') === 'password-updated')
                        <div class="bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 p-3 rounded-lg mb-4 text-sm">{{ __('messages.updated_success') }}</div>
                    @endif
                    <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
                        @csrf @method('PUT')
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.current_password') }}</label>
                            <input type="password" name="current_password" class="w-full px-3 sm:px-4 py-3 bg-slate-50 dark:bg-gray-800 border border-slate-200 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-primary outline-none dark:text-white text-sm transition">
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.new_password') }}</label>
                            <input type="password" name="password" class="w-full px-3 sm:px-4 py-3 bg-slate-50 dark:bg-gray-800 border border-slate-200 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-primary outline-none dark:text-white text-sm transition">
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.confirm_password') }}</label>
                            <input type="password" name="password_confirmation" class="w-full px-3 sm:px-4 py-3 bg-slate-50 dark:bg-gray-800 border border-slate-200 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-primary outline-none dark:text-white text-sm transition">
                        </div>
                        <button type="submit" class="w-full sm:w-auto bg-primary text-white px-4 sm:px-6 py-2.5 rounded-xl font-bold hover:bg-secondary transition text-xs sm:text-sm shadow-md shadow-primary/30">{{ __('messages.change_password_btn') }}</button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection