
let map;
let pharmacyMarkers = {};
let userLocationMarker = null;
let pharmaciesLoaded = false;

document.addEventListener("DOMContentLoaded", function () {
    const mapElement = document.getElementById("map");

    if (!mapElement || typeof L === "undefined") {
        console.error("Map element or Leaflet library not found!");
        return;
    }

    map = L.map("map").setView([30.0444, 31.2357], 11);

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "&copy; OpenStreetMap contributors",
        maxZoom: 19
    }).addTo(map);

    loadPharmacies();
});

async function loadPharmacies() {
    try {
        const response = await fetch("../../backend/get_pharmacies.php");

        if (!response.ok) {
            throw new Error("Could not connect to pharmacies database");
        }

        const pharmacies = await response.json();

        if (!Array.isArray(pharmacies)) {
            throw new Error("Invalid pharmacy data");
        }

        const bounds = [];

        pharmacies.forEach(function (pharmacy) {
            const lat = Number(pharmacy.latitude);
            const lng = Number(pharmacy.longitude);
            const pharmacyId = pharmacy.pharmacy_id;

            if (
                pharmacyId === undefined ||
                !Number.isFinite(lat) ||
                !Number.isFinite(lng) ||
                lat < -90 || lat > 90 ||
                lng < -180 || lng > 180
            ) {
                return;
            }

            const marker = L.marker([lat, lng]).addTo(map);

            const popup = document.createElement("div");

            const name = document.createElement("strong");
            name.textContent = pharmacy.pharmacy_name || "Unnamed Pharmacy";

            const address = document.createElement("p");
            address.textContent =
                "Address: " + (pharmacy.address || "Not available");

            const phone = document.createElement("p");
            phone.textContent =
                "Phone: " + (pharmacy.phone || "Not available");

            popup.appendChild(name);
            popup.appendChild(address);
            popup.appendChild(phone);

            marker.bindPopup(popup);

            pharmacyMarkers[String(pharmacyId)] = marker;

            bounds.push([lat, lng]);
        });

        const params = new URLSearchParams(window.location.search);
        const lat = Number(params.get("latitude"));
        const lng = Number(params.get("longitude"));

        if (
            params.has("latitude") &&
            params.has("longitude") &&
            Number.isFinite(lat) &&
            Number.isFinite(lng)
        ) {
            userLocationMarker = L.marker([lat, lng])
                .addTo(map)
                .bindPopup("Your Current Location");

            bounds.push([lat, lng]);
        }

        if (bounds.length > 0) {
            map.fitBounds(bounds, {
                padding: [30, 30],
                maxZoom: 13
            });
        }

        pharmaciesLoaded = true;

        console.log(
            "Pharmacies loaded:",
            Object.keys(pharmacyMarkers).length
        );

    } catch (error) {
        console.error("Map loading error:", error);
        alert("Could not load pharmacies on the map.");
    }
}

async function focusPharmacy(pharmacyId) {
    const mapSection = document.getElementById("pharmora-map-section");

    if (mapSection) {
        mapSection.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });
    }

    // Wait until pharmacy markers finish loading
    let attempts = 0;

    while (!pharmaciesLoaded && attempts < 50) {
        await new Promise(resolve => setTimeout(resolve, 200));
        attempts++;
    }

    if (!pharmaciesLoaded) {
        alert("The map is still loading. Please try again.");
        return;
    }

    const marker = pharmacyMarkers[String(pharmacyId)];

    if (!marker) {
        alert("This pharmacy location was not found on the map.");
        console.error("Pharmacy ID not found:", pharmacyId);
        return;
    }

    setTimeout(function () {
        map.invalidateSize();

        map.setView(marker.getLatLng(), 17, {
            animate: true
        });

        marker.openPopup();

    }, 400);
}

function findMyLocation() {
    if (!navigator.geolocation) {
        alert("Your browser does not support location.");
        return;
    }

    navigator.geolocation.getCurrentPosition(
        function (position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;

            map.setView([lat, lng], 14);

            if (userLocationMarker) {
                map.removeLayer(userLocationMarker);
            }

            userLocationMarker = L.marker([lat, lng])
                .addTo(map)
                .bindPopup("Your Current Location")
                .openPopup();
        },
        function () {
            alert("Please allow location access.");
        }
    );
}
