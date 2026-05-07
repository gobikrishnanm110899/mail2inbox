@script
    <script>
        (() => {
            const state = window.emailContactSheetMoveUiState ?? {
                dragging: null,
                suppressClickUntil: 0,
            };

            window.emailContactSheetMoveUiState = state;

            const normalizePosition = (value, maxPosition) => {
                const parsed = Number.parseInt(value, 10);
                if (! Number.isFinite(parsed)) {
                    return null;
                }

                return Math.max(1, Math.min(maxPosition, parsed));
            };

            const runMove = (type, key, position) => {
                if (type === 'row') {
                    $wire.moveContactSheetRow(String(key), position);

                    return;
                }

                $wire.moveContactSheetColumn(String(key), position);
            };

            window.emailContactSheetMoveUi = {
                prompt(type, key, maxPosition) {
                    if (! Number.isFinite(maxPosition) || maxPosition < 1) {
                        return false;
                    }

                    const rawValue = window.prompt(`Move ${type} to position (1-${maxPosition})`);
                    if (rawValue === null) {
                        return false;
                    }

                    const position = normalizePosition(rawValue, maxPosition);
                    if (position === null) {
                        return false;
                    }

                    runMove(type, key, position);

                    return true;
                },

                click(event, type, key, maxPosition) {
                    if (Date.now() < state.suppressClickUntil) {
                        event.preventDefault();
                        event.stopPropagation();

                        return false;
                    }

                    return this.prompt(type, key, maxPosition);
                },

                start(event, type, key) {
                    state.dragging = {
                        type,
                        key: String(key),
                    };
                    state.suppressClickUntil = 0;

                    if (event.dataTransfer) {
                        event.dataTransfer.effectAllowed = 'move';
                        event.dataTransfer.setData('text/plain', JSON.stringify(state.dragging));
                    }
                },

                over(event, type) {
                    if (! state.dragging || state.dragging.type !== type) {
                        return;
                    }

                    event.preventDefault();
                    if (event.dataTransfer) {
                        event.dataTransfer.dropEffect = 'move';
                    }
                },

                drop(event, type, position) {
                    if (! state.dragging || state.dragging.type !== type) {
                        return;
                    }

                    event.preventDefault();
                    runMove(type, state.dragging.key, Number(position));
                    state.dragging = null;
                    state.suppressClickUntil = Date.now() + 250;
                },

                end() {
                    state.dragging = null;
                    state.suppressClickUntil = Date.now() + 250;
                },
            };
        })();
    </script>
@endscript