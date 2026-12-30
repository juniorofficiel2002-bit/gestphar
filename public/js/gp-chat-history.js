(() => {
    if (window.gpHistoryV2) return;
    window.gpHistoryV2 = true;

    const initialized = new WeakSet();

    const style = document.createElement('style');

    style.textContent = `
        .gp-older-row {
            display: flex;
            margin: 12px 0;
        }

        .gp-older-mine {
            justify-content: flex-end;
        }

        .gp-older-other {
            justify-content: flex-start;
        }

        .gp-older-bubble {
            max-width: min(88%, 42rem);
            min-width: 0;
            padding: 12px 16px;
            border-radius: 16px;
            background: #64748b18;
            overflow-wrap: anywhere;
        }

        .gp-older-mine .gp-older-bubble {
            background: #047857;
            color: white;
        }

        .gp-older-meta {
            font-size: 11px;
            opacity: .75;
        }

        .gp-older-text {
            white-space: pre-wrap;
            font-size: 14px;
            margin: 5px 0;
        }

        .gp-older-file {
            display: block;
            margin-top: 8px;
            padding: 8px;
            border: 1px solid #94a3b866;
            border-radius: 10px;
        }

        .gp-older-image {
            display: block;
            width: 100%;
            max-width: 320px;
            aspect-ratio: 4 / 3;
            object-fit: contain;
            border-radius: 12px;
        }

        .gp-history-notice {
            text-align: center;
            font-size: 12px;
            padding: 10px;
            opacity: .75;
        }
    `;

    document.head.appendChild(style);

    function element(tag, className, text) {
        const node = document.createElement(tag);

        node.className = className;

        if (text !== undefined && text !== null) {
            node.textContent = String(text);
        }

        return node;
    }

    function safeUrl(value) {
        const url = new URL(value, location.origin);

        if (url.origin !== location.origin) {
            throw new Error('Invalid attachment URL');
        }

        return url.href;
    }

    function renderMessage(message) {
        const row = element(
            'div',
            'gp-older-row ' +
            (message.mine ? 'gp-older-mine' : 'gp-older-other')
        );

        row.dataset.gpMessageId = String(message.id);

        const bubble = element('div', 'gp-older-bubble');

        bubble.append(
            element('div', 'gp-older-meta', message.sender),
            element('div', 'gp-older-text', message.message)
        );

        for (const attachment of message.attachments || []) {
            const link = element('a', 'gp-older-file');

            link.href = safeUrl(attachment.download);

            if (attachment.preview) {
                const image = element('img', 'gp-older-image');

                image.src = safeUrl(attachment.preview);
                image.alt = attachment.name;
                image.loading = 'lazy';
                image.decoding = 'async';
                image.width = 320;
                image.height = 240;

                link.appendChild(image);
            }

            link.appendChild(
                element('span', '', attachment.name)
            );

            bubble.appendChild(link);
        }

        bubble.appendChild(
            element('div', 'gp-older-meta', message.time)
        );

        row.appendChild(bubble);

        return row;
    }

    function initialize(container) {
        if (initialized.has(container)) return;

        initialized.add(container);

        let busy = false;
        let done = false;
        let retryAt = 0;

        const french = container.dataset.historyLocale !== 'en';

        const notice = element('div', 'gp-history-notice');

        notice.setAttribute('role', 'status');

        function ids() {
            return Array.from(
                container.querySelectorAll('[data-gp-message-id]')
            ).map(node => node.dataset.gpMessageId);
        }

        async function loadOlder() {
            if (
                busy ||
                done ||
                Date.now() < retryAt ||
                !container.isConnected
            ) return;

            const current = ids();

            if (!current.length) return;

            const before = current.reduce(
                (a, b) => BigInt(a) < BigInt(b) ? a : b
            );

            busy = true;

            try {
                const url = new URL(
                    container.dataset.historyUrl,
                    location.origin
                );

                url.searchParams.set('before', before);

                const response = await fetch(url, {
                    credentials: 'same-origin',
                    redirect: 'error',
                    cache: 'no-store',
                    headers: {
                        Accept: 'application/json'
                    }
                });

                if (response.status === 429) {
                    retryAt = Date.now() + 10000;

                    notice.textContent = french
                        ? 'Veuillez patienter quelques instants.'
                        : 'Please wait a moment.';

                    container.prepend(notice);
                    return;
                }

                if (!response.ok) {
                    throw new Error('History unavailable');
                }

                const result = await response.json();

                if (!container.isConnected) return;

                const existing = new Set(ids());
                const fragment = document.createDocumentFragment();

                for (const message of result.messages) {
                    if (!existing.has(String(message.id))) {
                        fragment.appendChild(
                            renderMessage(message)
                        );
                    }
                }

                notice.remove();

                const height = container.scrollHeight;
                const top = container.scrollTop;

                container.prepend(fragment);

                done = !result.has_more;

                if (done) {
                    notice.textContent = french
                        ? 'Début de la conversation'
                        : 'Beginning of conversation';

                    container.prepend(notice);
                }

                container.scrollTop =
                    top + container.scrollHeight - height;

            } catch (_) {
                retryAt = Date.now() + 5000;

                notice.textContent = french
                    ? 'Historique temporairement indisponible.'
                    : 'History temporarily unavailable.';

                container.prepend(notice);

            } finally {
                busy = false;
            }
        }

        container.addEventListener('scroll', () => {
            if (container.scrollTop <= 60) {
                loadOlder();
            }
        }, { passive: true });

        const button = element(
            'button',
            'gp-history-notice',
            french ? 'Afficher les anciens messages' : 'Load older messages'
        );

        button.type = 'button';

        button.addEventListener('click', loadOlder);

        container.parentNode.insertBefore(button, container);
    }

    function scan() {
        document.querySelectorAll(
            '[data-gp-progressive-history]'
        ).forEach(initialize);
    }

    // Merge refreshed messages without discarding history.

    window.gpMergeChatMessages = function(container, incoming) {
        const nodes = Array.from(
            incoming.querySelectorAll('[data-gp-message-id]')
        );

        const existing = new Set(
            Array.from(
                container.querySelectorAll('[data-gp-message-id]')
            ).map(node => node.dataset.gpMessageId)
        );

        for (const node of nodes) {
            const id = node.dataset.gpMessageId;

            if (!existing.has(id)) {
                container.appendChild(
                    document.importNode(node, true)
                );

                existing.add(id);
            }
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scan);
    } else {
        scan();
    }

    document.addEventListener('livewire:navigated', scan);

    new MutationObserver(scan).observe(
        document.documentElement,
        { childList: true, subtree: true }
    );
})();