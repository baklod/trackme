<script setup>
import { Form, Head, Link, usePage, usePoll } from '@inertiajs/vue3';
import mapboxgl from 'mapbox-gl';
import 'mapbox-gl/dist/mapbox-gl.css';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    device: {
        type: Object,
        default: null,
    },
    mapboxToken: {
        type: String,
        default: '',
    },
});

usePoll(5000);

const page = usePage();
const user = computed(() => page.props.auth.user);
const apiToken = computed(() => page.flash?.apiToken);
const you = ref(null);
const locationError = ref('');
const mapElement = ref(null);
const logoutDialog = ref(null);

const recordedAt = computed(() => {
    if (! props.device?.location?.recordedAt) {
        return null;
    }

    return new Date(props.device.location.recordedAt).toLocaleString();
});

let map;
let deviceMarker;
let youMarker;
let watchId;
let resizeObserver;
let followPositions = true;

function coordinates(point) {
    return [Number(point.longitude), Number(point.latitude)];
}

function openLogoutDialog() {
    logoutDialog.value?.showModal();
}

function closeLogoutDialog() {
    logoutDialog.value?.close();
}

function findDevice() {
    if (! map || ! props.device?.location) {
        return;
    }

    followPositions = false;

    map.easeTo({
        center: coordinates(props.device.location),
        zoom: 16,
        pitch: 60,
        bearing: -20,
        duration: 800,
    });

    const popup = deviceMarker?.getPopup();

    if (popup && ! popup.isOpen()) {
        deviceMarker.togglePopup();
    }
}

function marker(color, position, label) {
    return new mapboxgl.Marker({ color })
        .setLngLat(position)
        .setPopup(new mapboxgl.Popup({ offset: 24 }).setText(label))
        .addTo(map);
}

function syncMarkers() {
    if (! map) {
        return;
    }

    if (props.device?.location) {
        const position = coordinates(props.device.location);

        if (deviceMarker) {
            deviceMarker.setLngLat(position);
            deviceMarker.getPopup()?.setText(props.device.name || props.device.id);
        } else {
            deviceMarker = marker('#f53003', position, props.device.name || props.device.id);
        }
    }

    if (you.value) {
        const position = [you.value.longitude, you.value.latitude];

        if (youMarker) {
            youMarker.setLngLat(position);
        } else {
            youMarker = marker('#2563eb', position, 'You');
        }
    }

    if (! followPositions) {
        return;
    }

    const bounds = new mapboxgl.LngLatBounds();
    let points = 0;

    if (deviceMarker) {
        bounds.extend(deviceMarker.getLngLat());
        points += 1;
    }

    if (youMarker) {
        bounds.extend(youMarker.getLngLat());
        points += 1;
    }

    if (points === 1) {
        map.easeTo({ center: bounds.getCenter(), zoom: 15, pitch: 60 });
    }

    if (points === 2) {
        const padding = window.innerWidth < 640 ? 48 : 80;

        map.fitBounds(bounds, { padding, maxZoom: 16, duration: 600, pitch: 60 });
    }
}

onMounted(() => {
    if (! props.mapboxToken || ! mapElement.value) {
        return;
    }

    mapboxgl.accessToken = props.mapboxToken;

    const deviceLocation = props.device?.location;

    map = new mapboxgl.Map({
        container: mapElement.value,
        style: 'mapbox://styles/mapbox/standard',
        center: deviceLocation ? coordinates(deviceLocation) : [120.9842, 14.5995],
        zoom: deviceLocation ? 15 : 12,
        pitch: 60,
        bearing: -20,
    });

    map.addControl(new mapboxgl.NavigationControl({ visualizePitch: true }), 'top-right');
    map.on('style.load', () => {
        map.setConfigProperty('basemap', 'show3dObjects', true);
    });
    map.on('dragstart', () => {
        followPositions = false;
    });
    map.on('load', syncMarkers);
    resizeObserver = new ResizeObserver(() => map.resize());
    resizeObserver.observe(mapElement.value);

    if (! navigator.geolocation) {
        locationError.value = 'This browser cannot read your phone location.';

        return;
    }

    watchId = navigator.geolocation.watchPosition(
        (position) => {
            you.value = {
                latitude: position.coords.latitude,
                longitude: position.coords.longitude,
                accuracy: Math.round(position.coords.accuracy),
            };
            locationError.value = '';
            syncMarkers();
        },
        () => {
            locationError.value = 'Allow location access to show your phone on the map.';
        },
        { enableHighAccuracy: true, maximumAge: 5000, timeout: 10000 },
    );
});

watch(() => props.device?.location, syncMarkers);

onUnmounted(() => {
    if (watchId !== undefined) {
        navigator.geolocation.clearWatch(watchId);
    }

    resizeObserver?.disconnect();
    map?.remove();
});
</script>

<template>
    <div class="min-h-dvh overflow-x-hidden bg-[#FDFDFC] text-[#1b1b18] dark:bg-[#0a0a0a] dark:text-[#EDEDEC]">
        <Head title="Dashboard" />
        <header class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 px-4 py-4 sm:px-6">
            <div class="min-w-0">
                <img
                    src="/images/TrackMe%20Location%20Orbit%20Logo.png"
                    alt="TrackMe"
                    class="h-20 w-28 object-cover object-center"
                >
                <p class="truncate text-sm text-[#706f6c] dark:text-[#A1A09A]">Signed in as {{ user?.name }}</p>
            </div>
            <Form action="/logout" method="post" class="shrink-0" #default="{ processing }">
                <button
                    type="button"
                    :disabled="processing"
                    class="min-h-9 rounded-sm bg-[#f53003] px-3 py-1.5 text-xs text-white hover:bg-[#d32900] disabled:cursor-not-allowed disabled:opacity-70"
                    @click="openLogoutDialog"
                >
                    Log out
                </button>
                <dialog
                    ref="logoutDialog"
                    aria-labelledby="logout-dialog-title"
                    aria-describedby="logout-dialog-description"
                    class="fixed inset-0 m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-sm overflow-y-auto border-0 bg-transparent p-0 text-inherit backdrop:bg-black/50"
                    @click.self="closeLogoutDialog"
                >
                    <div class="rounded-lg bg-white p-5 shadow-lg dark:bg-[#161615]">
                        <h2 id="logout-dialog-title" class="text-lg font-medium">Log out?</h2>
                        <p id="logout-dialog-description" class="mt-2 text-sm text-[#706f6c] dark:text-[#A1A09A]">
                            Are you sure you want to log out?
                        </p>
                        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                class="min-h-11 w-full rounded-sm border border-[#19140035] px-4 py-2 text-sm sm:w-auto dark:border-[#3E3E3A]"
                                @click="closeLogoutDialog"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="processing"
                                class="min-h-11 w-full rounded-sm bg-[#f53003] px-4 py-2 text-sm text-white hover:bg-[#d32900] disabled:cursor-not-allowed disabled:opacity-70 sm:w-auto"
                            >
                                {{ processing ? 'Logging out...' : 'Log out' }}
                            </button>
                        </div>
                    </div>
                </dialog>
            </Form>
        </header>

        <main class="px-4 pb-[max(1.5rem,env(safe-area-inset-bottom))] sm:px-6">
            <p v-if="apiToken" class="mb-4 break-all rounded-sm bg-white p-3 text-sm shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:bg-[#161615]">
                Device token: {{ apiToken }}. Save it into the tracker. It is shown only once.
            </p>
            <p v-if="!mapboxToken" class="mb-4 text-sm text-[#f53003]">The map token is missing.</p>
            <div ref="mapElement" class="h-[58dvh] min-h-72 w-full overflow-hidden rounded-lg sm:h-[55vh] lg:h-[70vh]" />

            <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-stretch">
                <section class="flex-1 rounded-lg bg-white p-4 text-sm shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:bg-[#161615]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="break-all font-medium text-[#f53003]">{{ device?.name || 'Device' }}</h2>
                            <p class="mt-1 break-all text-[#706f6c] dark:text-[#A1A09A]">{{ device?.id }}</p>
                        </div>
                        <Link
                            v-if="device"
                            href="/device/edit"
                            class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-sm border border-[#19140035] px-4 py-2 text-sm dark:border-[#3E3E3A]"
                        >
                            Edit device name
                        </Link>
                    </div>
                    <p v-if="device?.location" class="mt-2 break-all">{{ device.location.latitude }}, {{ device.location.longitude }}</p>
                    <p v-if="device?.location" class="mt-1">{{ device.location.speed ?? '0.00' }} km/h</p>
                    <p v-if="recordedAt" class="mt-1 text-[#706f6c] dark:text-[#A1A09A]">Updated {{ recordedAt }}</p>
                    <p v-else class="mt-2 text-[#706f6c] dark:text-[#A1A09A]">Waiting for a GPS fix from the tracker.</p>
                    <p v-if="locationError" class="mt-2 text-[#706f6c] dark:text-[#A1A09A]">{{ locationError }}</p>
                </section>
                <button
                    type="button"
                    class="min-h-11 rounded-sm bg-[#1b1b18] px-5 py-2.5 text-base text-white hover:bg-black disabled:cursor-not-allowed disabled:opacity-70 sm:self-start dark:bg-[#eeeeec] dark:text-[#1C1C1A] dark:hover:bg-white"
                    :disabled="!device?.location"
                    @click="findDevice"
                >
                    Find my device
                </button>
            </div>
        </main>
    </div>
</template>
