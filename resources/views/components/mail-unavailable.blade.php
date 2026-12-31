<div class="rounded-xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-800 dark:bg-amber-900/20"
     role="alert">

    <div class="mb-3 flex items-center gap-3">

        <svg class="h-6 w-6 shrink-0 text-amber-600 dark:text-amber-400"
             viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="1.7"
             aria-hidden="true">

            <rect x="3" y="5" width="18" height="14" rx="2"></rect>
            <path stroke-linecap="round"
                  stroke-linejoin="round"
                  d="m3 7 9 6 9-6"></path>

        </svg>

        <h2 class="text-sm font-semibold text-amber-800 dark:text-amber-300">
            {{ \App\Services\MailAvailabilityMessage::title() }}
        </h2>

    </div>

    <p class="text-sm leading-relaxed text-gray-700 dark:text-gray-300">
        {{ \App\Services\MailAvailabilityMessage::message() }}
    </p>

</div>
