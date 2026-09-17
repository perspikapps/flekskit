{{--
    Paddle checkout trigger.

    Buttons carry only the product name and, for a repository slot, which
    repository they unlock. The price is resolved server-side from the buyer's
    tier, so nothing here can be tampered with to buy at the wrong price.
--}}
<script>
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-gitklue-checkout]')

        if (!button) {
            return
        }

        button.disabled = true

        try {
            const response = await fetch(@json(route('gitklue.checkout')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    product: button.dataset.gitklueCheckout,
                    repo_id: button.dataset.gitklueRepo ? Number(button.dataset.gitklueRepo) : null,
                }),
            })

            const payload = await response.json()

            if (!response.ok) {
                throw new Error(payload.message || 'Checkout could not be opened.')
            }

            if (payload.checkout_url) {
                window.location.href = payload.checkout_url
            }
        } catch (error) {
            button.insertAdjacentHTML(
                'afterend',
                `<p class="mt-2 text-xs" style="color: var(--gitklue-danger);">${error.message}</p>`
            )
        } finally {
            button.disabled = false
        }
    })
</script>
