// Motion and small conveniences. Every page also works without this file.

(function () {
    'use strict';

    const JSON_HEADERS = { Accept: 'application/json' };

    /* ---------- Messages that pop up ---------- */

    const toasts = document.getElementById('toasts');

    function dismiss(toast, direction) {
        if (toast.classList.contains('leaving')) {
            return;
        }
        toast.style.setProperty('--exit', direction || 0);
        toast.classList.add('leaving');
        toast.addEventListener('transitionend', function () { toast.remove(); }, { once: true });
        setTimeout(function () { toast.remove(); }, 600);
    }

    // Closing the Undo message means the post really goes
    function finishDelete(toast) {
        const form = toast.querySelector('form');
        const data = new FormData(form);
        data.set('finish', '1');
        fetch('remove_post.php', { method: 'POST', body: data, headers: JSON_HEADERS, keepalive: true }).catch(function () {});
    }

    function setUpToast(toast) {
        const ring = toast.querySelector('.ring .time');
        const close = toast.querySelector('.toast-close');

        if (close) {
            close.addEventListener('click', function () { dismiss(toast); });
        }

        if (ring) {
            const seconds = toast.querySelector('.seconds');
            let undoing = false;

            toast.querySelector('form').addEventListener('submit', function () { undoing = true; });

            const tick = setInterval(function () {
                const animation = ring.getAnimations()[0];
                if (!animation || undoing) {
                    return;
                }
                seconds.textContent = Math.max(0, Math.ceil(10 - animation.currentTime / 1000));
            }, 200);

            ring.addEventListener('animationend', function () {
                clearInterval(tick);
                if (!undoing) {
                    finishDelete(toast);
                    dismiss(toast);
                }
            });
        } else if (!toast.classList.contains('toast-error')) {
            // Good news leaves by itself, unless someone is pointing at it
            let timer;
            const start = function () { timer = setTimeout(function () { dismiss(toast); }, 5000); };
            const stop = function () { clearTimeout(timer); };
            toast.addEventListener('pointerenter', stop);
            toast.addEventListener('pointerleave', start);
            toast.addEventListener('focusin', stop);
            toast.addEventListener('focusout', start);
            start();
        }

        // Swipe away
        let startX = null;

        toast.addEventListener('pointerdown', function (event) {
            if (!event.target.closest('button')) {
                startX = event.clientX;
                toast.setPointerCapture(event.pointerId);
                toast.classList.add('dragging');
            }
        });

        toast.addEventListener('pointermove', function (event) {
            if (startX !== null) {
                toast.style.setProperty('--drag', (event.clientX - startX) + 'px');
            }
        });

        const drop = function (event) {
            if (startX === null) {
                return;
            }
            const distance = event.clientX - startX;
            startX = null;
            toast.classList.remove('dragging');

            if (event.type === 'pointerup' && Math.abs(distance) > 90) {
                if (ring) {
                    finishDelete(toast);
                }
                dismiss(toast, Math.sign(distance));
            } else {
                toast.style.setProperty('--drag', '0px');
            }
        };

        toast.addEventListener('pointerup', drop);
        toast.addEventListener('pointercancel', drop);
    }

    function showError(message) {
        const toast = document.createElement('div');
        const text = document.createElement('p');
        const close = document.createElement('button');
        toast.className = 'toast toast-error';
        toast.setAttribute('role', 'alert');
        text.textContent = message;
        close.type = 'button';
        close.className = 'toast-close';
        close.textContent = 'Dismiss';
        toast.append(text, close);
        toasts.append(toast);
        setUpToast(toast);
    }

    toasts.querySelectorAll('.toast').forEach(setUpToast);

    /* ---------- Search opens out of its icon ---------- */

    const search = document.querySelector('.search');
    const searchInput = search.querySelector('input');
    const searchButton = search.querySelector('button');

    function openSearch(open) {
        search.classList.toggle('open', open);
        searchButton.setAttribute('aria-expanded', open);
    }

    openSearch(search.classList.contains('open'));

    search.addEventListener('submit', function (event) {
        if (!search.classList.contains('open')) {
            event.preventDefault();
            openSearch(true);
            searchInput.focus();
        } else if (searchInput.value.trim() === '') {
            event.preventDefault();
            openSearch(false);
        }
    });

    search.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && search.classList.contains('open')) {
            openSearch(false);
            searchButton.focus();
        }
    });

    /* ---------- Likes ---------- */

    document.querySelectorAll('.like-form').forEach(function (form) {
        const button = form.querySelector('button');
        const count = form.querySelector('.like-count');

        function show(liked, total) {
            button.setAttribute('aria-pressed', liked);
            button.setAttribute('aria-label', 'Like this post. Likes: ' + total);
            count.textContent = total;
            form.elements.liked.value = liked ? '0' : '1';
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            if (form.dataset.sending) {
                return;
            }

            const before = { liked: form.elements.liked.value === '0', total: Number(count.textContent) };
            const data = new FormData(form);

            form.dataset.sending = '1';
            show(!before.liked, before.total + (before.liked ? -1 : 1));

            fetch(form.action, { method: 'POST', body: data, headers: JSON_HEADERS })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error(response.status);
                    }
                    return response.json();
                })
                .then(function (result) {
                    if (result.redirect) {
                        location.href = result.redirect;
                    } else {
                        show(result.liked, result.count);
                    }
                })
                .catch(function () {
                    show(before.liked, before.total);
                    showError("Your like wasn't saved. Reload the page and try again.");
                })
                .finally(function () { delete form.dataset.sending; });
        });
    });

    /* ---------- Hold to delete ---------- */

    const HOLD_TIME = 1000;

    document.querySelectorAll('.delete-form').forEach(function (form) {
        const button = form.querySelector('button');
        const label = button.querySelector('.label');
        let timer = null;
        let held = false;
        let pressed = false;

        label.textContent = 'Hold to delete';

        function start() {
            if (timer || held) {
                return;
            }
            pressed = true;
            button.classList.add('holding');
            label.textContent = 'Keep holding';
            timer = setTimeout(function () {
                timer = null;
                held = true;
                label.textContent = 'Deleting';
                form.submit();
            }, HOLD_TIME);
        }

        function stop() {
            if (!held) {
                clearTimeout(timer);
                timer = null;
                button.classList.remove('holding');
                label.textContent = 'Hold to delete';
                setTimeout(function () { pressed = false; }, 50);
            }
        }

        button.addEventListener('pointerdown', function (event) {
            if (event.button === 0) {
                start();
            }
        });
        ['pointerup', 'pointerleave', 'pointercancel', 'blur', 'keyup'].forEach(function (name) {
            button.addEventListener(name, stop);
        });
        button.addEventListener('keydown', function (event) {
            if (event.key === ' ' || event.key === 'Enter') {
                event.preventDefault();
                start();
            }
        });
        button.addEventListener('contextmenu', function (event) { event.preventDefault(); });

        // A click without holding deletes nothing. Screen readers can send a
        // click with no press before it: those get a question instead.
        button.addEventListener('click', function (event) {
            event.preventDefault();
            if (!pressed && confirm('Delete this post?')) {
                form.submit();
            }
        });
    });

    /* ---------- Writing: live cover and publishing progress ---------- */

    const postForm = document.querySelector('.post-form');

    if (postForm) {
        const book = document.getElementById('preview-book');
        const cover = document.getElementById('preview-cover');
        const photo = document.getElementById('preview-photo');
        const title = postForm.elements.title;
        const category = postForm.elements.category_id;
        const image = postForm.elements.image;
        const savedPhoto = photo.hidden ? '' : photo.src;

        const updateTitle = function () {
            const text = title.value.trim();
            const length = Array.from(text).length;
            const longest = Math.max(...text.split(/\s+/).map(function (word) { return Array.from(word).length; }));
            document.getElementById('preview-title').textContent = text || 'Your title here';
            cover.dataset.size = length > 70 || longest > 14 ? 'long' : (length > 32 || longest > 11 ? 'medium' : 'short');
        };

        const updateCategory = function () {
            const option = category.selectedOptions[0];
            book.className = 'book ' + option.dataset.cover;
            document.getElementById('preview-category').textContent = option.value ? option.textContent : '';
        };

        const updatePhoto = function () {
            const file = image.files[0];
            if (photo.src.startsWith('blob:')) {
                URL.revokeObjectURL(photo.src);
            }
            photo.src = file ? URL.createObjectURL(file) : (savedPhoto || 'data:,');
            photo.hidden = !file && !savedPhoto;
            cover.classList.toggle('with-photo', !photo.hidden);
        };

        title.addEventListener('input', updateTitle);
        category.addEventListener('change', updateCategory);
        image.addEventListener('change', updatePhoto);
        updateTitle();
        updateCategory();
        updatePhoto();

        const button = postForm.querySelector('.progress-btn');
        const label = button.querySelector('.label');
        const idleLabel = label.textContent;
        const errorBox = postForm.querySelector('.form-error');

        const fail = function (message) {
            const text = document.createElement('p');
            text.className = 'message error';
            text.textContent = message;
            errorBox.replaceChildren(text);
            button.classList.remove('busy');
            button.removeAttribute('aria-disabled');
            button.style.setProperty('--progress', 0);
            label.textContent = idleLabel;
            errorBox.scrollIntoView({ block: 'center' });
        };

        postForm.addEventListener('submit', function (event) {
            event.preventDefault();

            if (button.classList.contains('busy')) {
                return;
            }

            if (image.files[0] && image.files[0].size > 4 * 1024 * 1024) {
                fail('The image must be smaller than 4 MB.');
                return;
            }

            const data = new FormData(postForm);
            data.set('submit', '1');

            errorBox.replaceChildren();
            button.classList.add('busy');
            button.setAttribute('aria-disabled', 'true');
            label.textContent = postForm.dataset.busy;

            const request = new XMLHttpRequest();
            request.open('POST', location.href);
            request.setRequestHeader('Accept', JSON_HEADERS.Accept);

            request.upload.addEventListener('progress', function (progress) {
                if (progress.lengthComputable) {
                    button.style.setProperty('--progress', progress.loaded / progress.total);
                }
            });

            request.addEventListener('load', function () {
                let result = null;
                try {
                    result = JSON.parse(request.responseText);
                } catch (error) {
                    // Not JSON: handled below
                }

                if (result && result.error) {
                    fail(result.error);
                } else if (result && result.redirect && result.redirect !== 'login.php') {
                    label.textContent = postForm.dataset.done;
                    button.classList.add('done');
                    location.href = result.redirect;
                } else if (request.status === 413) {
                    fail('The image must be smaller than 4 MB.');
                } else {
                    fail("You've been logged out. Copy your text somewhere safe, then log in and try again.");
                }
            });

            request.addEventListener('error', function () {
                fail("The post couldn't be sent. Check your connection and try again.");
            });

            request.send(data);
        });

        // Coming back with the Back button must not leave it stuck
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                button.classList.remove('busy', 'done');
                button.removeAttribute('aria-disabled');
                button.style.setProperty('--progress', 0);
                label.textContent = idleLabel;
            }
        });
    }

    /* ---------- Show password ---------- */

    document.querySelectorAll('.toggle-password').forEach(function (button) {
        button.addEventListener('click', function () {
            const field = document.getElementById(button.getAttribute('aria-controls'));
            const show = field.type === 'password';
            field.type = show ? 'text' : 'password';
            button.textContent = show ? 'Hide' : 'Show';
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });
})();
