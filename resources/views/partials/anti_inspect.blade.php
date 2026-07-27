@production
<script>
    document.addEventListener('contextmenu', event => event.preventDefault());

    // Prevent middle click (scroll wheel click)
    // document.addEventListener('auxclick', function(event) {
    //     if (event.button === 1) {
    //         event.preventDefault();
    //         event.stopPropagation();
    //     }
    // });

    // document.addEventListener('mousedown', function(event) {
    //     if (event.button === 1) {
    //         event.preventDefault();
    //         event.stopPropagation();
    //     }
    // });

    document.addEventListener('keydown', function(event) {
        // Prevent F12
        if (event.keyCode === 123) {
            event.preventDefault();
            return false;
        }
        // Prevent Ctrl+Shift+I
        if (event.ctrlKey && event.shiftKey && event.keyCode === 73) {
            event.preventDefault();
            return false;
        }
        // Prevent Ctrl+Shift+J
        if (event.ctrlKey && event.shiftKey && event.keyCode === 74) {
            event.preventDefault();
            return false;
        }
        // Prevent Ctrl+Shift+C
        if (event.ctrlKey && event.shiftKey && event.keyCode === 67) {
            event.preventDefault();
            return false;
        }
        // Prevent Ctrl+U
        if (event.ctrlKey && event.keyCode === 85) {
            event.preventDefault();
            return false;
        }
    });

    // ─── DOM Tamper Detection & Auto-Revert ───────────────────────────────────
    (function() {
        let _toastTimeout = null;
        let _reverting = false;

        // Show a warning toast (works with or without Livewire/Alpine)
        function showTamperToast() {
            if (_toastTimeout) return; // debounce – one toast at a time

            // Try Livewire toast / window.toast if available
            if (typeof window.$wire !== 'undefined') {
                try {
                    window.$wire.call('notifyTamper');
                } catch (_) {}
            }

            // Always show our own fallback toast
            let existing = document.getElementById('__tamper-toast__');
            if (existing) existing.remove();

            const toast = document.createElement('div');
            toast.id = '__tamper-toast__';
            toast.setAttribute('style', [
                'position:fixed',
                'top:20px',
                'right:20px',
                'z-index:999999',
                'background:#dc2626',
                'color:#fff',
                'padding:14px 22px',
                'border-radius:10px',
                'font-size:14px',
                'font-weight:600',
                'box-shadow:0 4px 24px rgba(0,0,0,0.35)',
                'display:flex',
                'align-items:center',
                'gap:10px',
                'animation:__tamper-slide-in__ 0.3s ease',
            ].join(';'));

            toast.innerHTML = `
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
                পেজের কোনো তথ্য পরিবর্তন করার অনুমতি নেই! পরিবর্তন বাতিল করা হয়েছে।`;

            // Inject keyframe once
            if (!document.getElementById('__tamper-style__')) {
                const style = document.createElement('style');
                style.id = '__tamper-style__';
                style.textContent = `
                    @keyframes __tamper-slide-in__ {
                        from { opacity:0; transform:translateX(60px); }
                        to   { opacity:1; transform:translateX(0);    }
                    }`;
                document.head.appendChild(style);
            }

            document.body.appendChild(toast);

            _toastTimeout = setTimeout(() => {
                toast.remove();
                _toastTimeout = null;
            }, 4000);
        }

        // Build a snapshot map: element → { text, attrs }
        const _snap = new WeakMap();

        function snapshot(node) {
            if (node.nodeType !== 1) return; // elements only
            const attrs = {};
            for (const attr of node.attributes) {
                attrs[attr.name] = attr.value;
            }
            _snap.set(node, {
                text: node.innerHTML,
                attrs: attrs,
            });
        }

        function snapshotAll() {
            document.querySelectorAll('body *').forEach(snapshot);
        }

        // Revert a changed element back to its snapshot
        function revert(node) {
            const s = _snap.get(node);
            if (!s) return;

            _reverting = true;

            // Revert inner HTML (text / child nodes)
            if (node.innerHTML !== s.text) {
                node.innerHTML = s.text;
            }

            // Revert attributes
            // Remove attrs added by attacker
            for (const attr of [...node.attributes]) {
                if (!(attr.name in s.attrs)) {
                    node.removeAttribute(attr.name);
                }
            }
            // Restore original attrs
            for (const [name, value] of Object.entries(s.attrs)) {
                if (node.getAttribute(name) !== value) {
                    node.setAttribute(name, value);
                }
            }

            // Revert input / select values directly
            if (node.tagName === 'INPUT' || node.tagName === 'TEXTAREA') {
                node.value = s.attrs.value ?? '';
            }
            if (node.tagName === 'SELECT') {
                const defaultOpt = s.attrs['data-default'] ?? s.attrs.value ?? '';
                node.value = defaultOpt;
            }

            setTimeout(() => {
                _reverting = false;
            }, 0);
        }

        // Start observing after full page load
        window.addEventListener('load', function() {
            snapshotAll();

            const observer = new MutationObserver(function(mutations) {
                if (_reverting) return; // ignore our own revert writes

                let tampered = false;

                for (const mutation of mutations) {
                    // Skip our own toast element
                    if (mutation.target && mutation.target.id === '__tamper-toast__') continue;
                    if (mutation.target && mutation.target.closest && mutation.target.closest('#__tamper-toast__')) continue;

                    tampered = true;

                    // Revert the changed node
                    const target = mutation.target.nodeType === 1 ?
                        mutation.target :
                        mutation.target.parentElement;

                    if (target) revert(target);

                    // Also revert any added nodes
                    mutation.addedNodes.forEach(n => {
                        if (n.nodeType === 1) n.remove();
                    });
                }

                if (tampered) {
                    showTamperToast();
                }
            });

            observer.observe(document.body, {
                childList: true,
                subtree: true,
                attributes: true,
                characterData: true,
                attributeOldValue: true,
                characterDataOldValue: true,
            });
        });
    })();
    // ─────────────────────────────────────────────────────────────────────────
</script>
@endproduction