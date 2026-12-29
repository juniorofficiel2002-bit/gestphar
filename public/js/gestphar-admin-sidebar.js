(function () {
    'use strict';

    if (window.GestpharAdminSidebar) {
        return;
    }

    const STORAGE_KEY = 'gestphar:admin:sidebar:active-group';

    const GROUPS = {
        overview: ['Vue générale', 'Overview'],
        commerce: ['Commerce'],
        customers: ['Gestion des clients', 'Customer management'],
        software: ['Logiciel', 'Software'],
        communication: ['Communication'],
        website: ['Contenus du site', 'Website content'],
        monitoring: ['Supervision', 'Monitoring'],
        security: ['Sécurité', 'Security'],
        reports: ['Rapports', 'Reports'],
        system: ['Outils système', 'System tools'],
        configuration: ['Configuration'],
        navigation: ['Navigation'],
    };

    let previousLocation = null;

    // ============================================
    // STOCKAGE LOCAL
    // ============================================

    function readPreference() {
        try {
            return localStorage.getItem(STORAGE_KEY);
        } catch {
            return null;
        }
    }

    function savePreference(group) {
        try {
            localStorage.setItem(
                STORAGE_KEY,
                group ?? '__none__'
            );
        } catch {
            // Le menu reste utilisable sans stockage local.
        }
    }

    // ============================================
    // IDENTIFICATION DES CATEGORIES
    // ============================================

    function normalize(value) {
        return String(value ?? '')
            .normalize('NFC')
            .trim()
            .toLowerCase();
    }

    function getGroupKey(label) {
        const normalized = normalize(label);

        for (const [key, labels] of Object.entries(GROUPS)) {
            if (
                labels.some(
                    (item) => normalize(item) === normalized
                )
            ) {
                return key;
            }
        }

        return null;
    }

    // ============================================
    // MENU ADMINISTRATIF PRINCIPAL
    // ============================================

    function getSidebar() {
        return document.querySelector(
            '.fi-main-sidebar'
        );
    }

    function getGroups() {
        const sidebar = getSidebar();

        if (!sidebar) {
            return [];
        }

        return Array.from(
            sidebar.querySelectorAll(
                '.fi-sidebar-nav .fi-sidebar-group[data-group-label]'
            )
        )
            .map((element) => {
                const label = element.dataset.groupLabel;
                const key = getGroupKey(label);

                return {
                    element,
                    label,
                    key,
                };
            })
            .filter((group) => group.key !== null);
    }

    function getStore() {
        if (
            !window.Alpine ||
            typeof window.Alpine.store !== 'function'
        ) {
            return null;
        }

        return window.Alpine.store('sidebar') ?? null;
    }

    // ============================================
    // OUVERTURE EXCLUSIVE
    // ============================================

    function openOnly(store, selectedKey) {
        const groups = getGroups();

        if (!groups.length) {
            return;
        }

        const knownLabels = new Set(
            Object.values(GROUPS).flat()
        );

        const current = Array.isArray(store.collapsedGroups)
            ? store.collapsedGroups
            : [];

        // Conserver les sous-menus et groupes externes.
        const preserved = current.filter(
            (label) => !knownLabels.has(label)
        );

        const collapsed = groups
            .filter(
                (group) => group.key !== selectedKey
            )
            .map(
                (group) => group.label
            );

        const next = [
            ...new Set([
                ...preserved,
                ...collapsed,
            ]),
        ];

        if (
            current.length !== next.length ||
            current.some(
                (label, index) => label !== next[index]
            )
        ) {
            store.collapsedGroups = next;
        }
    }

    // ============================================
    // CATEGORIE DE LA PAGE ACTIVE
    // ============================================

    function getActiveGroup() {
        return getGroups().find(
            (group) =>
                group.element.classList.contains('fi-active')
        ) ?? null;
    }

    // ============================================
    // EXTENSION DU MECANISME NATIF FILAMENT
    // ============================================

    function install(store) {
        if (
            store.__gestpharAccordionInstalled
        ) {
            return;
        }

        if (
            typeof store.toggleCollapsedGroup !== 'function'
        ) {
            return;
        }

        const originalToggle =
            store.toggleCollapsedGroup;

        store.toggleCollapsedGroup = function (label) {
            const key = getGroupKey(label);

            const groups = getGroups();

            const group = groups.find(
                (item) => item.label === label
            );

            // Ne pas modifier les sous-menus natifs.
            if (!key || !group) {
                return originalToggle.call(this, label);
            }

            if (this.groupIsCollapsed(label)) {
                openOnly(this, key);

                savePreference(key);

                return;
            }

            // Autoriser la fermeture de toutes les catégories.
            openOnly(this, null);

            savePreference(null);
        };

        store.__gestpharAccordionInstalled = true;
    }

    // ============================================
    // RESTAURATION DES PREFERENCES
    // ============================================

    function synchronize() {
        const store = getStore();

        if (!store || !getSidebar()) {
            return;
        }

        if (!getGroups().length) {
            return;
        }

        install(store);

        const active = getActiveGroup();

        const preference = readPreference();

        const currentLocation = window.location.pathname;

        const pageChanged =
            previousLocation !== currentLocation;

        previousLocation = currentLocation;

        // Une nouvelle page donne la priorité
        // à sa catégorie active.
        if (pageChanged && active) {
            openOnly(store, active.key);

            savePreference(active.key);

            return;
        }

        if (preference === '__none__') {
            openOnly(store, null);

            return;
        }

        if (
            preference &&
            getGroups().some(
                (group) => group.key === preference
            )
        ) {
            openOnly(store, preference);

            return;
        }

        if (active) {
            openOnly(store, active.key);

            savePreference(active.key);

            return;
        }

        openOnly(store, null);
    }

    // ============================================
    // INITIALISATION
    // ============================================

    function initialize() {
        requestAnimationFrame(() => {
            requestAnimationFrame(synchronize);
        });
    }

    document.addEventListener(
        'alpine:initialized',
        initialize
    );

    document.addEventListener(
        'livewire:navigated',
        initialize
    );

    document.addEventListener(
        'DOMContentLoaded',
        initialize
    );

    window.addEventListener(
        'pageshow',
        initialize
    );

    window.GestpharAdminSidebar = {
        synchronize: initialize,
    };

    if (document.readyState !== 'loading') {
        initialize();
    }
})();