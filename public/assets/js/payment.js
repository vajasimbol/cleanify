document.addEventListener("DOMContentLoaded", function () {
    const payBtn = document.getElementById("btn-pay-now");
    if (!payBtn) return;

    payBtn.addEventListener("click", function () {
        const address = document.getElementById("delivery_address").value;
        const voucher = document.getElementById("voucher")?.value || null;
        const note = document.getElementById("note").value;
        const lat = document.getElementById("latitude").value;
        const lon = document.getElementById("longitude").value;

        const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value;

        if (!paymentMethod) {
            Swal.fire("Perhatian", "Pilih metode pembayaran!", "warning");
            return;
        }

        if (!address) {
            Swal.fire("Perhatian", "Alamat pengiriman harus diisi!", "warning");
            return;
        }
        if (!note || note.length < 5) {
            Swal.fire("Perhatian", "Catatan minimal 5 karakter!", "warning");
            return;
        }
        if (!lat || !lon) {
            Swal.fire("Perhatian", "Silakan pilih lokasi di peta!", "warning");
            return;
        }

        fetch(checkoutUrl, {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": csrfToken,
                "Content-Type": "application/json",
            },
            body: JSON.stringify({
                address,
                voucher,
                note,
                latitude: lat,
                longitude: lon,
                payment_method: paymentMethod, // 🔥 WAJIB
            }),
        })
            .then((res) => res.json())
            .then((data) => {
                if (data.status === "error") {
                    Swal.fire("Gagal", data.message, "error");
                    return;
                }

                // Jika COD → langsung sukses
                if (data.cod === true) {
                    Swal.fire("Pesanan COD berhasil dibuat!", "", "success")
                        .then(() => window.location.href = "/customer/dashboard");
                    return;
                }

                // Jika Midtrans
                snap.pay(data.snap_token, {
                    onSuccess: function () {
                        Swal.fire("Pembayaran Berhasil!", "", "success").then(
                            () => window.location.href = "/customer/dashboard"
                        );
                    },
                    onPending: function () {
                        Swal.fire("Menunggu Pembayaran...", "", "info").then(
                            () => window.location.href = "/customer/dashboard"
                        );
                    },
                    onError: function () {
                        Swal.fire("Pembayaran Gagal!", "", "error");
                    },
                });
            })
            .catch((err) => {
                console.error(err);
                Swal.fire("Error", "Terjadi kesalahan saat checkout", "error");
            });
    });
});
