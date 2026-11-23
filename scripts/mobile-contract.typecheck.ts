import type { components, operations } from '../contracts/mobile-api.js';

// Compile-time consumer checks: opaque IDs, safe discriminated navigation and
// actual endpoint bindings, rather than only parsing a generated declaration.
type DeepLink = components['schemas']['PushDeepLink'];
const tripLink: DeepLink = { version: 1, screen: 'trip_details', resource_id: 'trip_demo_1500' };
const homeLink: DeepLink = { version: 1, screen: 'home', resource_id: null };
// @ts-expect-error A detail screen requires an opaque resource ID.
const missingResource: DeepLink = { version: 1, screen: 'trip_details', resource_id: null };
// @ts-expect-error Top-level screens must not carry a resource ID.
const unexpectedResource: DeepLink = { version: 1, screen: 'home', resource_id: 'trip_demo_1500' };
// @ts-expect-error Arbitrary URL navigation is not an allowlisted screen.
const unsafeNavigation: DeepLink = { version: 1, screen: 'webview', resource_id: null };
const opaqueTripId: components['schemas']['Trip']['id'] = '1500';
// @ts-expect-error Identifiers must remain strings even when Core IDs are numeric.
const numericTripId: components['schemas']['Trip']['id'] = 1500;
type CreateTripBody = operations['createTrip']['requestBody']['content']['application/json'];
type RegistrationResult = operations['registerAccount']['responses'][201]['content']['application/json'];
type TripDetails = operations['getTrip']['responses'][200]['content']['application/json'];
void [tripLink, homeLink, missingResource, unexpectedResource, unsafeNavigation, opaqueTripId, numericTripId];
export type { CreateTripBody, RegistrationResult, TripDetails };

// Pricing catalog IDs keep existing category codes and opaque vehicle IDs separate.
type ServiceCatalog = operations['listServiceTypes']['responses'][200]['content']['application/json'];
type CategoryCatalog = operations['listPricingVehicleCategories']['responses'][200]['content']['application/json'];
const category: components['schemas']['PricingVehicleCategory'] = {
  id: 'suv', name: 'SUV', available: true, minimum_hours: 3,
};
// @ts-expect-error Categories and vehicle IDs are never coerced to database integers.
const numericCategory: components['schemas']['PricingVehicleCategory']['id'] = 2;
const returnLeg: components['schemas']['ReturnLeg'] = {
  pickup: { address: 'Synthetic pickup', latitude: null, longitude: null, place_id: 'synthetic-place' },
  dropoff: { address: 'Synthetic destination', latitude: null, longitude: null, place_id: null },
  scheduled_at: '2026-12-02T17:00:00Z',
};
void [category, numericCategory, returnLeg];
export type { ServiceCatalog, CategoryCatalog };
