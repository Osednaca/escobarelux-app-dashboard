import { readFile } from 'node:fs/promises';
import { spawnSync } from 'node:child_process';
import assert from 'node:assert/strict';
import path from 'node:path';
import YAML from 'yaml';
import { root, generateTypes } from './generate-types.mjs';
import { validateContract } from './validate-contract.mjs';

function runLocal(relative, args) {
  const result = spawnSync(process.execPath, [path.join(root, 'node_modules', relative), ...args], {
    cwd: root,
    encoding: 'utf8',
    env: { ...process.env, REDOCLY_TELEMETRY: 'off', REDOCLY_SUPPRESS_UPDATE_NOTICE: 'true' },
  });
  if (result.stdout) process.stdout.write(result.stdout);
  if (result.stderr) process.stderr.write(result.stderr);
  if (result.error) throw result.error;
  if (result.status !== 0) throw new Error(`${relative} failed with status ${result.status}.`);
}

runLocal('@redocly/cli/bin/cli.js', ['lint', 'openapi.yaml', '--config', 'redocly.yaml']);
const source = await readFile(path.join(root, 'openapi.yaml'), 'utf8');
const parsed = YAML.parseDocument(source, { uniqueKeys: true });
assert.equal(parsed.errors.length, 0, parsed.errors.map(error => error.message).join('\n'));
const doc = parsed.toJS();
const manifest = JSON.parse(await readFile(path.join(root, 'docs/fixtures/mobile-api.json'), 'utf8'));
const result = validateContract(doc, manifest);
if (result.errors.length) {
  console.error(result.errors.join('\n'));
  throw new Error(`Contract validation failed: ${result.errors.length} errors.`);
}
console.log(`Contract validation PASS: ${JSON.stringify(result.stats)}`);

const mutations = [
  ['selected place missing query ID', /required query place_id missing/, (_, f) => { delete f.fixtures.find(item => item.operation_id === 'resolvePlace' && item.direction === 'request').value.query.place_id; }],
  ['invalid optional quote retry key', /fewer than 16|shorter than 16/, (_, f) => { f.fixtures.find(item => item.operation_id === 'createQuote' && item.variant === 'idempotent_retry').context.headers['Idempotency-Key'] = 'short'; }],
  ['round trip missing return leg', /return_leg|return pickup/, (_, f) => { delete f.fixtures.find(item => item.operation_id === 'createQuote' && item.direction === 'request' && item.variant === 'round_trip').value.return_leg; }],
  ['return pickup before outbound', /return pickup after outbound/, (_, f) => { f.fixtures.find(item => item.operation_id === 'createQuote' && item.direction === 'request' && item.variant === 'round_trip').value.return_leg.scheduled_at = '2026-10-09T17:00:00Z'; }],
  ['round trip without accepted quote', /quote_id/, (_, f) => { delete f.fixtures.find(item => item.operation_id === 'requestManualTrip' && item.direction === 'request' && item.variant === 'accepted_pricing_quote').value.quote_id; }],
  ['accepted quote price mismatch', /matching immutable public pricing/, (_, f) => { f.fixtures.find(item => item.operation_id === 'requestManualTrip' && item.direction === 'response' && item.variant === 'accepted_pricing_quote').value.data.quoted_total.amount_minor++; }],
  ['internal rate exposed in quote', /additional properties/, (_, f) => { f.fixtures.find(item => item.operation_id === 'createQuote' && item.direction === 'response' && item.variant === 'round_trip').value.data.price_per_mile = 700; }],
  ['manual request missing idempotency', /Idempotency-Key missing/, (d) => { d.paths['/trips/requests'].post.parameters = []; }],
  ['manual request forged price', /additional properties/, (_, f) => { f.fixtures.find(item => item.operation_id === 'requestManualTrip' && item.direction === 'request').value.total = 1; }],
  ['manual confirmation without quote', /requires administrator quotation/, (_, f) => { f.fixtures.find(item => item.variant === 'manual_confirmed').value.data.quoted_total = null; }],
  ['manual confirmation without provenance', /requires Moovs reference/, (_, f) => { f.fixtures.find(item => item.variant === 'manual_confirmed').value.data.reservation_method = null; }],
  ['pending manual request claiming price', /pending quote must remain unpriced/, (_, f) => { f.fixtures.find(item => item.operation_id === 'requestManualTrip' && item.direction === 'response').value.data.quoted_total = { amount_minor: 1, currency: 'USD' }; }],
  ['unresolved reference', /Unresolved reference/, (d) => { d.components.schemas.Trip.properties.status.$ref = '#/components/schemas/Missing'; }],
  ['external reference', /External\/unsupported reference/, (d) => { d.components.schemas.Trip.properties.status.$ref = 'https://invalid.example.test/schema'; }],
  ['non-planned endpoint', /delivery status/, (d) => { d.paths['/trips'].post['x-delivery-status'] = 'implemented'; }],
  ['missing screen impact', /mobile screens/, (d) => { delete d.paths['/trips'].post['x-mobile-screens']; }],
  ['missing idempotency', /Idempotency-Key missing/, (d) => { d.paths['/trips'].post.parameters = []; }],
  ['missing fixture operation coverage', /success response fixture missing/, (_, f) => { f.fixtures = f.fixtures.filter(item => !(item.operation_id === 'registerAccount' && item.direction === 'response')); }],
  ['wrong endpoint schema binding', /schema binding mismatch/, (_, f) => { f.fixtures.find(item => item.operation_id === 'registerAccount' && item.direction === 'response').schema_name = 'TripResponse'; }],
  ['missing required idempotency context', /required header Idempotency-Key missing/, (_, f) => { f.fixtures.find(item => item.operation_id === 'createTrip' && item.direction === 'request').context.headers = {}; }],
  ['fractional money', /integer|money must/, (_, f) => { f.fixtures.find(item => item.schema_name === 'PricingBreakdown').value.subtotal = 12000.5; }],
  ['incorrect price total', /pricing arithmetic mismatch/, (_, f) => { f.fixtures.find(item => item.schema_name === 'PricingBreakdown').value.total++; }],
  ['missing detail deep-link resource', /must be string/, (_, f) => { f.fixtures.find(item => item.schema_name === 'PushDeepLink').value.resource_id = null; }],
  ['resource on non-detail deep link', /must be null/, (_, f) => { f.fixtures.find(item => item.schema_name === 'PushDeepLink').value.screen = 'home'; }],
  ['non-string FCM value', /FCM data values must be strings/, (_, f) => { f.fixtures.find(item => item.schema_name === 'PushNotification').value.data.contract_version = 1; }],
  ['invalid serialized FCM deep link', /must be valid JSON/, (_, f) => { f.fixtures.find(item => item.schema_name === 'PushNotification').value.data.deep_link = '{'; }],
  ['unsafe FCM navigation', /allowed values/, (_, f) => { f.fixtures.find(item => item.schema_name === 'PushNotification').value.data.deep_link = JSON.stringify({ version: 1, screen: 'webview', resource_id: null }); }],
  ['premature reservation confirmation', /confirmed operation must/, (_, f) => { f.fixtures.find(item => item.schema_name === 'ReservationOperationResponse' && item.variant === 'default').value.data.status = 'confirmed'; }],
  ['confirmed unpaid mobile reservation', /pending\/failed payment/, (_, f) => { f.fixtures.find(item => item.schema_name === 'TripResponse' && item.variant === 'default').value.data.payment_status = 'pending'; }],
  ['confirmed mobile trip without provider reference', /requires Moovs reference/, (_, f) => { f.fixtures.find(item => item.schema_name === 'TripResponse' && item.variant === 'default').value.data.moovs_reservation_id = null; }],
  ['non-UTC instant', /UTC with Z suffix/, (_, f) => { f.fixtures.find(item => item.schema_name === 'TripResponse' && item.variant === 'default').value.data.created_at = '2026-10-01T20:00:00-07:00'; }],
  ['unknown named scenario example', /no schema-bound manifest counterpart/, (d) => { d.components.examples.unbound = { value: { unpublished: true } }; }],
  ['unexpected request field', /additional properties/, (_, f) => { f.fixtures.find(item => item.operation_id === 'createTrip' && item.direction === 'request').value.customer_id = 'customer-injection'; }],
  ['invalid email format', /format "email"/, (_, f) => { f.fixtures.find(item => item.operation_id === 'registerAccount' && item.direction === 'request').value.email = 'not-an-email'; }],
  ['nonempty 204 body', /bodyless response/, (_, f) => { f.fixtures.find(item => item.status_code === 204).value = {}; }],
  ['unverified registration falsely trusted', /registration cannot claim email verified/, (_, f) => { f.fixtures.find(item => item.operation_id === 'registerAccount' && item.direction === 'response').value.data.account.email_verified = true; }],
  ['missing frozen mock clock', /frozen UTC mock clock/, (_, f) => { delete f.fixture_clock; }],
  ['available quote already expired', /available mock quote must not be expired/, (_, f) => { f.fixtures.find(item => item.schema_name === 'QuoteResponse' && item.variant === 'default').value.data.expires_at = '2020-01-01T00:00:00Z'; }],
  ['missing HTTP retry hint', /Retry-After header missing/, (d) => {
    const reference = d.paths['/trips'].post.responses['429'];
    const response = reference.$ref ? reference.$ref.slice(2).split('/').reduce((value, key) => value[key], d) : reference;
    delete response.headers['Retry-After'];
  }],
];
for (const [name, expected, mutate] of mutations) {
  const changedDoc = structuredClone(doc);
  const changedManifest = structuredClone(manifest);
  mutate(changedDoc, changedManifest);
  const negative = validateContract(changedDoc, changedManifest);
  assert(negative.errors.some(error => expected.test(error)), `Negative test '${name}' did not detect its intended failure: ${negative.errors.slice(0, 3).join('; ')}`);
  console.log(`Negative test PASS: ${name}`);
}
console.log(`Negative validation PASS: ${mutations.length} in-memory mutations rejected; source artifacts unchanged.`);
const lines = await generateTypes({ check: true });
console.log(`Generated types reproducibility PASS: ${lines} lines.`);
runLocal('typescript/bin/tsc', ['--project', 'tsconfig.contract.json']);
console.log('TypeScript strict declaration check PASS. Contract check complete.');
