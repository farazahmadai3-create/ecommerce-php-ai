// ---------- STRIPE PAYMENT UI ----------
async function initStripePayment(clientSecret) {
    if (!clientSecret) return;

    const stripe = Stripe(window.STRIPE_PUBLIC_KEY);

    // Create Elements
    const elements = stripe.elements();
    const card = elements.create("card");
    card.mount("#card-element");

    // Handle form submission
    const form = document.getElementById("stripe-form");
    if (!form) return;

    form.addEventListener("submit", async (e) => {
        e.preventDefault();

        document.getElementById("pay-btn").disabled = true;
        document.getElementById("pay-btn").innerText = "Processing...";

        const { paymentIntent, error } = await stripe.confirmCardPayment(clientSecret, {
            payment_method: {
                card: card
            }
        });

        if (error) {
            alert(error.message);
            document.getElementById("pay-btn").innerText = "Pay";
            document.getElementById("pay-btn").disabled = false;
        } else {
            // Success → redirect
            window.location.href = "/payment/success";
        }
    });
}


// ---------- PAYPAL PAYMENT UI ----------
function initPayPalButton(approveUrl) {
    if (!approveUrl) return;

    const btn = document.getElementById("paypal-btn");
    if (!btn) return;

    btn.addEventListener("click", () => {
        window.open(approveUrl, "_blank");
        alert("After completing PayPal payment, return to the site.");
    });
}
