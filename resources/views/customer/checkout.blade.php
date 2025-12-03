@extends('customer.template')

@section('content')
    <div class="container py-4">

        <h3 class="mb-3">Review Pesanan</h3>

        <h5>Data Pemesan</h5>
        <p><strong>Nama:</strong> {{ Auth::user()->name }}</p>
        <p><strong>No.Telp:</strong> {{ Auth::user()->phone }}</p>

        <div class="mb-3 position-relative">
            <label class="form-label">Alamat Pengiriman</label>
            <input type="text" id="delivery_address" class="form-control"
                placeholder="Masukkan alamat atau pilih dari peta..." required>

            <!-- DROPDOWN SUGGEST -->
            <div id="autocomplete-list" class="list-group position-absolute w-100 shadow"
                style="z-index: 9999; max-height: 250px; overflow-y:auto; display:none;">
            </div>
        </div>

        <div class="mb-3">
            <label for="note" class="form-label">Catatan (Wajib)</label>
            <textarea name="note" id="note" class="form-control" required placeholder="Contoh: nama gang, no rumah, dll.."></textarea>
        </div>


        <button class="btn btn-outline-primary mb-3" onclick="toggleMap()">
            Pilih Lokasi dari Peta
        </button>

        <!-- MAP WRAPPER -->
        <div id="mapContainer"
            style="width:100%; max-width:500px; height:320px; border:1px solid #ccc;
                    border-radius:8px; display:none; margin-bottom:20px; position:relative;">
            <div id="map" style="width:100%; height:100%; border-radius:8px;"></div>

            <button onclick="toggleMap()"
                style="position:absolute; top:8px; right:8px; background:red;
                           color:white; border:none; padding:4px 8px;
                           font-size:12px; border-radius:4px; z-index:999;">
                Tutup ✖
            </button>
        </div>

        <input type="hidden" id="latitude" name="latitude">
        <input type="hidden" id="longitude" name="longitude">
        <div id="voucher-info"></div>
        <div class="mb-3">
            <hr>

            <!-- Review Pesanan -->
            <h5>Pesanan Anda</h5>
            <div id="review-items">
                @foreach ($cartItems as $item)
                    <div class="border rounded p-2 mb-2">
                        <strong>{{ $item->service->name }}</strong>
                        <p>Qty: {{ $item->quantity }}</p>
                        <p>Harga: Rp{{ number_format($item->service->price) }}</p>
                    </div>
                @endforeach
            </div>

            <hr>

            <!-- Ringkasan Harga -->
            <div class="mt-3">

                <!-- Subtotal -->
                <div class="d-flex justify-content-between">
                    <span>Subtotal</span>
                    <span id="subtotal-display">Rp{{ number_format($total) }}</span>
                </div>

                <!-- Potongan Voucher -->
                <div class="d-flex justify-content-between mt-1" id="discount-row" style="display: none;">
                    <span>Potongan Voucher</span>
                    <span id="discount-display">- Rp0</span>
                </div>

                <hr>

                <!-- Total -->
                <div class="d-flex justify-content-between fw-bold">
                    <span>Total</span>
                    <span id="total-display">Rp{{ number_format($total) }}</span>
                </div>
            </div>
            <h5 class="mt-4">Metode Pembayaran</h5>

            <div class="form-check mb-2">
                <input class="form-check-input" type="radio" name="payment_method" value="midtrans" checked>
                <label class="form-check-label">Pembayaran Online (Midtrans)</label>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input" type="radio" name="payment_method" value="cod">
                <label class="form-check-label">Bayar di Tempat (COD)</label>
            </div>


            <!-- Tombol Bayar -->
            <button id="btn-pay-now" class="btn btn-primary w-100 mt-3">
                Bayar Sekarang
            </button>

        </div>


        {{-- OPENLAYERS CDN --}}
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/ol@v9.2.4/ol.css">
        <script src="https://cdn.jsdelivr.net/npm/ol@v9.2.4/dist/ol.js"></script>
    @endsection

    @push('scripts')
        <script>
            let map, medanPolygon = null,
                markerLayer, markerSource;
            const defaultLat = 3.545099;
            const defaultLng = 98.64672;

            function toggleMap() {
                const box = document.getElementById("mapContainer");
                box.style.display = (box.style.display === "none") ? "block" : "none";

                setTimeout(() => {
                    map.updateSize();
                }, 200);
            }

            // =======================
            // REVERSE GEOCODING
            // =======================
            async function getAddress(lat, lon) {
                const res = await fetch(
                    `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}`
                );
                const json = await res.json();
                return json.display_name || "Alamat tidak ditemukan";
            }

            // =======================
            // CHECK DALAM POLYGON
            // =======================
            function pointInPolygon(lat, lon) {
                if (!medanPolygon) return true; // sementara izinkan sampai polygon loaded
                const point = ol.proj.fromLonLat([lon, lat]);
                return medanPolygon.intersectsCoordinate(point);
            }

            document.addEventListener("DOMContentLoaded", () => {

                markerSource = new ol.source.Vector();
                markerLayer = new ol.layer.Vector({
                    source: markerSource
                });

                map = new ol.Map({
                    target: 'map',
                    layers: [
                        new ol.layer.Tile({
                            source: new ol.source.OSM()
                        }),
                        markerLayer
                    ],
                    view: new ol.View({
                        center: ol.proj.fromLonLat([defaultLng, defaultLat]),
                        zoom: 13
                    })
                });

                // =======================
                // LOAD GEOJSON BATAS MEDAN
                // =======================
                fetch("{{ asset('assets/js/medan.geojson') }}")
                    .then(res => res.json())
                    .then(geojson => {
                        const vectorSource = new ol.source.Vector({
                            features: new ol.format.GeoJSON().readFeatures(geojson, {
                                featureProjection: "EPSG:3857"
                            })
                        });

                        medanPolygon = vectorSource.getFeatures()[0].getGeometry();

                        const vectorLayer = new ol.layer.Vector({
                            source: vectorSource,
                            style: new ol.style.Style({
                                stroke: new ol.style.Stroke({
                                    color: "blue",
                                    width: 2
                                }),
                                fill: new ol.style.Fill({
                                    color: "rgba(0,123,255,0.2)"
                                })
                            })
                        });

                        map.addLayer(vectorLayer);
                    });

                // =======================
                // DEFAULT MARKER
                // =======================
                const defaultMarker = new ol.Feature({
                    geometry: new ol.geom.Point(ol.proj.fromLonLat([defaultLng, defaultLat]))
                });

                defaultMarker.setStyle(new ol.style.Style({
                    image: new ol.style.Icon({
                        src: "https://cdn-icons-png.flaticon.com/512/684/684908.png",
                        scale: 0.07
                    })
                }));

                markerSource.addFeature(defaultMarker);

                // =======================
                // CLICK MAP
                // =======================
                map.on("click", async function(evt) {
                    const [lon, lat] = ol.proj.toLonLat(evt.coordinate);

                    if (!pointInPolygon(lat, lon)) {
                        alert("Lokasi berada di luar Kota Medan!");
                        return;
                    }

                    markerSource.clear();

                    const newMarker = new ol.Feature({
                        geometry: new ol.geom.Point(ol.proj.fromLonLat([lon, lat]))
                    });

                    newMarker.setStyle(new ol.style.Style({
                        image: new ol.style.Icon({
                            src: "https://cdn-icons-png.flaticon.com/512/684/684908.png",
                            scale: 0.07
                        })
                    }));

                    markerSource.addFeature(newMarker);

                    const address = await getAddress(lat, lon);
                    document.getElementById("delivery_address").value = address;
                    // document.getElementById("review-address").innerText = address;
                    document.getElementById("latitude").value = lat;
                    document.getElementById("longitude").value = lon;

                    toggleMap();
                });

            });

            // =======================
            // AUTOCOMPLETE SEARCH
            // =======================
            let typingTimer;
            const input = document.getElementById("delivery_address");
            const listBox = document.getElementById("autocomplete-list");

            input.addEventListener("input", function() {
                const query = this.value.trim();
                clearTimeout(typingTimer);

                if (query.length < 3) {
                    listBox.style.display = "none";
                    return;
                }

                typingTimer = setTimeout(() => searchAddress(query), 400);
            });

            async function searchAddress(query) {
                const url =
                    `https://nominatim.openstreetmap.org/search?format=json&q=${query}&addressdetails=1&limit=8&countrycodes=id`;

                const res = await fetch(url);
                const data = await res.json();

                listBox.innerHTML = "";
                if (data.length === 0) {
                    listBox.style.display = "none";
                    return;
                }

                listBox.style.display = "block";

                data.forEach(item => {
                    const fullAddr = item.display_name;
                    const lat = parseFloat(item.lat);
                    const lon = parseFloat(item.lon);

                    if (medanPolygon && !pointInPolygon(lat, lon)) return;

                    const div = document.createElement("button");
                    div.className = "list-group-item list-group-item-action";
                    div.textContent = fullAddr;

                    div.onclick = () => {
                        input.value = fullAddr;
                        listBox.style.display = "none";
                        moveMarker(lat, lon);
                    };

                    listBox.appendChild(div);
                });
            }

            // =======================
            // Pindahkan marker setelah autocomplete
            // =======================
            function moveMarker(lat, lon) {
                markerSource.clear();

                const newMarker = new ol.Feature({
                    geometry: new ol.geom.Point(ol.proj.fromLonLat([lon, lat]))
                });

                newMarker.setStyle(new ol.style.Style({
                    image: new ol.style.Icon({
                        src: "https://cdn-icons-png.flaticon.com/512/684/684908.png",
                        scale: 0.07
                    })
                }));

                markerSource.addFeature(newMarker);

                map.getView().animate({
                    center: ol.proj.fromLonLat([lon, lat]),
                    zoom: 16,
                    duration: 500
                });

                document.getElementById("latitude").value = lat;
                document.getElementById("longitude").value = lon;
                // document.getElementById("review-address").innerText = input.value;
            }

            // untuk klaim voucher
            document.getElementById("applyVoucher").addEventListener("click", function() {
                let code = document.getElementById("voucher").value.trim();
                if (code === "") {
                    alert("Masukkan kode voucher terlebih dahulu");
                    return;
                }

                fetch("/api/check-voucher?code=" + code)
                    .then(res => res.json())
                    .then(data => {

                        document.getElementById("voucherMessage").classList.add("d-none");
                        document.getElementById("voucherSuccess").classList.add("d-none");

                        if (data.status === "error") {
                            document.getElementById("voucherMessage").innerText = data.message;
                            document.getElementById("voucherMessage").classList.remove("d-none");
                            return;
                        }

                        // Voucher valid
                        document.getElementById("voucher_hidden").value = code;
                        document.getElementById("voucherSuccess").innerText =
                            "Voucher berhasil digunakan! Diskon: Rp " + data.discount;
                        document.getElementById("voucherSuccess").classList.remove("d-none");

                        // Update tampilan total harga
                        document.getElementById("totalHarga").innerText = "Rp " + data.final_total;
                    })
                    .catch(err => console.error(err));
            });
        </script>
        <script>
            document.addEventListener("DOMContentLoaded", function() {

                document.getElementById('btn-check-voucher').addEventListener('click', function() {

                    let code = document.getElementById('voucher').value;

                    fetch("{{ route('voucher.check') }}", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json",
                                "X-CSRF-TOKEN": "{{ csrf_token() }}"
                            },
                            body: JSON.stringify({
                                code: code
                            })
                        })
                        .then(res => res.json())
                        .then(data => {

                            if (data.success) {

                                // tampilkan potongan
                                document.getElementById("discount-row").style.display = "flex";

                                document.getElementById("discount-display").innerText =
                                    "- Rp" + new Intl.NumberFormat('id-ID').format(data.discount);

                                document.getElementById("total-display").innerText =
                                    "Rp" + new Intl.NumberFormat('id-ID').format(data.final_total);

                                // simpan voucher
                                document.getElementById("voucher_hidden").value = code;

                                document.getElementById("voucher-message").style.display = "block";
                                document.getElementById("voucher-message").innerText =
                                    "Voucher berhasil digunakan!";
                            } else {
                                document.getElementById("voucher-message").style.display = "block";
                                document.getElementById("voucher-message").innerText =
                                    data.message || "Voucher tidak valid";
                            }
                        });
                });

            });
        </script>
    @endpush
