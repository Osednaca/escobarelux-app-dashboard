import Ajv2020 from 'ajv/dist/2020.js';
import addFormats from 'ajv-formats';
import { isDeepStrictEqual } from 'node:util';

const methods = new Set(['get', 'post', 'put', 'patch', 'delete', 'options', 'head', 'trace']);
const pricingFields = ['subtotal', 'discounts', 'points_discount', 'membership_discount', 'fees', 'taxes', 'tip', 'total'];
const idempotentOperations = new Set(['createPaymentPreparation', 'createTrip', 'requestManualTrip', 'requestTripCancellation', 'purchaseProduct', 'registerDevice', 'recordPopupImpression']);

/** No remote reference resolution or provider calls. Every assertion runs on local artifacts. */
export function validateContract(doc, manifest) {
  const errors = [];
  const stats = { operations: 0, schemas: 0, fixtures: 0, namedExamples: 0, schemaExamples: 0, mediaExamples: 0, contexts: 0 };
  const requireThat = (condition, message) => { if (!condition) errors.push(message); };
  function resolve(ref) {
    if (!ref?.startsWith('#/')) throw new Error(`External/unsupported reference: ${ref}`);
    let value = doc;
    for (const segment of ref.slice(2).split('/')) {
      const key = segment.replaceAll('~1', '/').replaceAll('~0', '~');
      if (value == null || !Object.hasOwn(value, key)) throw new Error(`Unresolved reference: ${ref}`);
      value = value[key];
    }
    return value;
  }
  function dereference(value) { return value?.$ref ? resolve(value.$ref) : value; }
  function walk(value, fn, path = '$') {
    if (value === null || typeof value !== 'object') return;
    fn(value, path);
    for (const [key, child] of Object.entries(value)) walk(child, fn, `${path}/${key}`);
  }
  walk(doc, (value, path) => {
    if (value.$ref) {
      try { resolve(value.$ref); } catch (error) { errors.push(`${path}: ${error.message}`); }
    }
  });
  requireThat(doc.openapi === '3.1.0', 'Expected OpenAPI 3.1.0.');
  requireThat(doc.jsonSchemaDialect === 'https://json-schema.org/draft/2020-12/schema', 'Expected JSON Schema 2020-12 dialect.');
  requireThat(manifest.synthetic === true, 'Fixture manifest must be explicitly synthetic.');
  requireThat(manifest.contract_version === doc.info?.version, 'Fixture and OpenAPI versions must agree.');
  requireThat(typeof manifest.fixture_clock === 'string' && manifest.fixture_clock.endsWith('Z') && Number.isFinite(Date.parse(manifest.fixture_clock)), 'Fixtures require a valid frozen UTC mock clock.');
  requireThat(manifest.base_path === '/api/v1' && doc.servers?.some(server => server.url === '/api/v1'), 'Expected /api/v1 base path.');
  const schemas = doc.components?.schemas ?? {};
  const fixtureList = manifest.fixtures ?? [];
  const validators = new Map();
  // OpenAPI annotations (e.g. x-known-values) are permitted; all JSON Schema
  // validation keywords and RFC3339/URI/email formats remain enforced.
  const ajv = new Ajv2020({ allErrors: true, strict: false, validateFormats: true, validateSchema: true, allowUnionTypes: true });
  addFormats(ajv);
  function validate(schema, value, label) {
    if (!schema) { errors.push(`${label}: missing schema.`); return; }
    const key = JSON.stringify(schema);
    try {
      let validator = validators.get(key);
      if (!validator) {
        validator = ajv.compile({ ...schema, components: { schemas } });
        validators.set(key, validator);
      }
      if (!validator(value)) errors.push(`${label}: ${ajv.errorsText(validator.errors, { separator: '; ' })}`);
    } catch (error) { errors.push(`${label}: schema compile failed: ${error.message}`); }
  }
  function validateNamed(name, value, label) {
    requireThat(Object.hasOwn(schemas, name), `${label}: unknown component ${name}.`);
    if (schemas[name]) validate({ $ref: `#/components/schemas/${name}` }, value, label);
  }
  function semantics(value, label) {
    walk(value, (node, path) => {
      const location = `${label}${path.slice(1)}`;
      if (pricingFields.every(field => Object.hasOwn(node, field)) && Object.hasOwn(node, 'currency')) {
        requireThat(pricingFields.every(field => Number.isSafeInteger(node[field]) && node[field] >= 0), `${location}: money must be nonnegative safe integer minor units.`);
        const total = node.subtotal - node.discounts - node.points_discount - node.membership_discount + node.fees + node.taxes + node.tip;
        requireThat(Number.isSafeInteger(total) && total >= 0 && total === node.total, `${location}: pricing arithmetic mismatch.`);
      }
      if (node.version !== undefined && node.screen !== undefined) validateNamed('PushDeepLink', node, `${location}: deep link`);
      if (node.vehicle && node.pricing && node.expires_at && node.status === 'available') {
        requireThat(Date.parse(node.expires_at) > Date.parse(manifest.fixture_clock), `${location}: available mock quote must not be expired relative to fixture_clock.`);
      }
      if (node.vehicle && node.pricing && node.expires_at && node.status === 'expired') {
        requireThat(Date.parse(node.expires_at) <= Date.parse(manifest.fixture_clock), `${location}: expired mock quote must be expired relative to fixture_clock.`);
      }
      if (node.notification && node.data?.deep_link !== undefined) {
        requireThat(Object.values(node.data).every(item => typeof item === 'string'), `${location}: FCM data values must be strings.`);
        try { validateNamed('PushDeepLink', JSON.parse(node.data.deep_link), `${location}: serialized deep link`); }
        catch { errors.push(`${location}: FCM deep_link must be valid JSON.`); }
      }
      if (node.reservation_state !== undefined && node.source !== undefined) {
        if (node.reservation_state === 'confirmed' && node.source === 'mobile_app') {
          if (node.reservation_method === 'manual_request') {
            requireThat(Number.isSafeInteger(node.quoted_total?.amount_minor) && node.quoted_total.amount_minor > 0 && node.requested_vehicle != null, `${location}: confirmed manual reservation requires administrator quotation and requested vehicle.`);
          } else {
            requireThat(typeof node.moovs_reservation_id === 'string' && node.moovs_reservation_id.length > 0, `${location}: confirmed mobile reservation requires Moovs reference.`);
          }
          requireThat(['paid', 'not_required', 'refunded', 'partially_refunded'].includes(node.payment_status), `${location}: confirmed mobile reservation cannot have pending/failed payment.`);
        }
        if (['pending_quote', 'pending_confirmation'].includes(node.reservation_state)) {
          const acceptedQuote = typeof node.quote_id === 'string' && node.quote_id.length > 0;
          requireThat(node.reservation_method === 'manual_request' && node.status?.code === node.reservation_state && node.payment_status === 'not_required' && node.assigned_driver === null && node.assigned_vehicle === null, `${location}: manual pending request cannot claim confirmation, payment or allocation.`);
          requireThat(acceptedQuote ? node.reservation_state === 'pending_confirmation' && node.pricing?.total === node.quoted_total?.amount_minor && node.pricing?.total > 0 : node.pricing === null, `${location}: accepted quote requires matching immutable public pricing; unquoted requests cannot claim calculated pricing.`);
          requireThat(node.reservation_state !== 'pending_quote' || node.quoted_total === null, `${location}: pending quote must remain unpriced.`);
          requireThat(node.reservation_state !== 'pending_confirmation' || node.quoted_total?.amount_minor > 0, `${location}: pending confirmation requires administrator quotation.`);
        }
        if (['processing', 'recovery_pending', 'failed'].includes(node.reservation_state)) {
          requireThat(!['in_progress', 'completed'].includes(node.status?.code), `${location}: unresolved/failed reservation cannot be operationally completed.`);
        }
      }
      if (node.service_type === 'round_trip') {
        requireThat(node.return_leg != null && Date.parse(node.return_leg.scheduled_at) > Date.parse(node.scheduled_at), `${location}: round trip requires a return pickup after outbound pickup.`);
      }
      if (Object.hasOwn(node, 'trip') && Object.hasOwn(node, 'failure') && Object.hasOwn(node, 'retry_after_seconds')) {
        if (node.status === 'confirmed') {
          requireThat(node.trip?.reservation_state === 'confirmed' && node.failure === null && node.retry_after_seconds === null, `${location}: confirmed operation must have confirmed trip, no failure or polling delay.`);
        }
        if (['processing', 'recovery_pending'].includes(node.status)) {
          requireThat(node.trip?.reservation_state !== 'confirmed' && Number.isInteger(node.retry_after_seconds) && node.retry_after_seconds > 0, `${location}: pending operation cannot confirm a trip and must provide polling delay.`);
        }
        if (node.status === 'failed') {
          requireThat(node.failure !== null && node.trip?.reservation_state !== 'confirmed' && node.retry_after_seconds === null, `${location}: failed operation requires failure and no confirmed trip/polling delay.`);
        }
      }
      if (Object.hasOwn(node, 'has_more') && Object.hasOwn(node, 'next_cursor')) {
        requireThat(node.has_more ? typeof node.next_cursor === 'string' && node.next_cursor.length > 0 : node.next_cursor === null, `${location}: cursor/has_more inconsistency.`);
      }
      for (const [key, item] of Object.entries(node)) {
        if (typeof item === 'string' && /^\d{4}-\d{2}-\d{2}T/.test(item)) {
          requireThat(item.endsWith('Z'), `${location}/${key}: timestamps must be UTC with Z suffix.`);
        }
      }
    });
  }
  for (const [name, schema] of Object.entries(schemas)) {
    stats.schemas++;
    // Compile every component, even components with no fixture.
    try { ajv.compile({ ...schema, components: { schemas } }); }
    catch (error) { errors.push(`${name}: schema compile failed: ${error.message}`); }
    walk(schema, (node, path) => {
      if (Array.isArray(node.examples)) {
        for (const [index, example] of node.examples.entries()) {
          stats.schemaExamples++;
          validate(node, example, `${name}${path.slice(1)} example ${index}`);
          semantics(example, `${name} schema example ${index}`);
        }
      }
    });
  }
  const operations = new Map();
  for (const [path, item] of Object.entries(doc.paths ?? {})) {
    for (const [method, operation] of Object.entries(item)) {
      if (!methods.has(method)) continue;
      const id = operation.operationId;
      requireThat(id && !operations.has(id), `${method} ${path}: missing/duplicate operationId.`);
      operations.set(id, { path, method, operation, parameters: [...(item.parameters ?? []), ...(operation.parameters ?? [])].map(dereference) });
      stats.operations++;
      requireThat(operation['x-delivery-status'] === 'planned', `${id}: current milestone delivery status must be planned.`);
      requireThat(Array.isArray(operation['x-mobile-screens']) && operation['x-mobile-screens'].length > 0, `${id}: missing affected mobile screens.`);
      const security = operation.security ?? doc.security;
      requireThat(Array.isArray(security) && (security.length === 0 || security.some(value => Object.hasOwn(value, 'sanctum'))), `${id}: unsupported/missing authentication declaration.`);
      if (idempotentOperations.has(id)) {
        requireThat((operation.parameters ?? []).map(dereference).some(param => param.in === 'header' && param.name === 'Idempotency-Key' && param.required === true), `${id}: required Idempotency-Key missing.`);
        requireThat(Object.hasOwn(operation.responses, '409'), `${id}: idempotency conflict response missing.`);
      }
      for (const match of path.matchAll(/\{([^}]+)\}/g)) {
        requireThat(operations.get(id).parameters.some(param => param.in === 'path' && param.name === match[1] && param.required === true), `${id}: path parameter ${match[1]} missing.`);
      }
    }
  }
  function checkContext(entry, context, label) {
    stats.contexts++;
    validateNamed('RequestContext', context, label);
    if (!context) return;
    const groups = { path: context.path, query: context.query, header: context.headers };
    for (const parameter of entry.parameters) {
      const group = groups[parameter.in] ?? {};
      const key = parameter.in === 'header' ? Object.keys(group).find(item => item.toLowerCase() === parameter.name.toLowerCase()) : parameter.name;
      const value = key === undefined ? undefined : group[key];
      requireThat(!parameter.required || value !== undefined, `${label}: required ${parameter.in} ${parameter.name} missing.`);
      if (value !== undefined) validate(parameter.schema, value, `${label}/${parameter.name}`);
    }
    for (const groupName of ['path', 'query']) {
      for (const name of Object.keys(context[groupName] ?? {})) {
        requireThat(entry.parameters.some(param => param.in === groupName && param.name === name), `${label}: undeclared ${groupName} ${name}.`);
      }
    }
  }
  const seenFixtures = new Set();
  for (const [index, fixture] of fixtureList.entries()) {
    stats.fixtures++;
    const label = `fixture ${index} ${fixture.operation_id}/${fixture.direction}/${fixture.variant}`;
    const identity = `${fixture.operation_id}/${fixture.direction}/${fixture.status_code}/${fixture.schema_name}/${fixture.variant}`;
    requireThat(!seenFixtures.has(identity), `${label}: duplicate fixture identity.`);
    seenFixtures.add(identity);
    requireThat(['request', 'response', 'dto'].includes(fixture.direction), `${label}: unknown direction.`);
    const entry = operations.get(fixture.operation_id);
    requireThat(Boolean(entry), `${label}: unknown operation.`);
    if (!entry) continue;
    if (fixture.schema_name !== null) validateNamed(fixture.schema_name, fixture.value, label);
    semantics(fixture.value, label);
    if (fixture.direction === 'request') {
      const media = dereference(entry.operation.requestBody)?.content?.['application/json'];
      if (media) {
        requireThat(media.schema.$ref === `#/components/schemas/${fixture.schema_name}`, `${label}: request schema binding mismatch.`);
        validate(media.schema, fixture.value, `${label} request`);
        checkContext(entry, fixture.context, `${label} context`);
      } else {
        requireThat(fixture.schema_name === 'RequestContext', `${label}: bodyless request must use RequestContext.`);
        checkContext(entry, fixture.value, `${label} context`);
      }
    }
    if (fixture.direction === 'response') {
      const response = dereference(entry.operation.responses?.[String(fixture.status_code)]);
      requireThat(Boolean(response), `${label}: undeclared response status ${fixture.status_code}.`);
      const media = response?.content?.['application/json'];
      if (media) {
        requireThat(media.schema.$ref === `#/components/schemas/${fixture.schema_name}`, `${label}: response schema binding mismatch.`);
        validate(media.schema, fixture.value, `${label} response`);
        if (fixture.operation_id === 'registerAccount' && fixture.status_code === 201) {
          requireThat(fixture.value?.data?.account?.email_verified === false, `${label}: email/password registration cannot claim email verified without proof.`);
        }
      } else requireThat(fixture.status_code === 204 && fixture.schema_name === null && fixture.value === null, `${label}: bodyless response requires 204/null schema/null value.`);
    }
  }
  function mediaExamples(media, label) {
    requireThat(media.schema !== undefined, `${label}: JSON media schema missing.`);
    requireThat(media.examples && Object.keys(media.examples).length > 0, `${label}: examples missing.`);
    if (media.example !== undefined) { validate(media.schema, media.example, `${label}/example`); semantics(media.example, label); stats.mediaExamples++; }
    for (const [name, reference] of Object.entries(media.examples ?? {})) {
      const example = dereference(reference);
      requireThat(Object.hasOwn(example, 'value'), `${label}/${name}: external/missing example value.`);
      if (Object.hasOwn(example, 'value')) {
        stats.mediaExamples++;
        validate(media.schema, example.value, `${label}/${name}`);
        semantics(example.value, `${label}/${name}`);
      }
    }
  }
  for (const [id, entry] of operations) {
    requireThat(fixtureList.some(f => f.operation_id === id && f.direction === 'request'), `${id}: request fixture missing.`);
    requireThat(fixtureList.some(f => f.operation_id === id && f.direction === 'response' && f.status_code >= 200 && f.status_code < 300), `${id}: success response fixture missing.`);
    checkContext(entry, entry.operation['x-request-example'], `${id} x-request-example`);
    const bodyMedia = dereference(entry.operation.requestBody)?.content?.['application/json'];
    if (bodyMedia) mediaExamples(bodyMedia, `${id} request`);
    for (const [code, reference] of Object.entries(entry.operation.responses ?? {})) {
      const response = dereference(reference);
      const media = response.content?.['application/json'];
      if (code === '204') requireThat(!response.content, `${id}: 204 must not declare response content.`);
      else { requireThat(Boolean(media), `${id}/${code}: JSON response media missing.`); if (media) mediaExamples(media, `${id} response ${code}`); }
      if (['429', '503'].includes(code)) requireThat(Boolean(response.headers?.['Retry-After']), `${id}/${code}: Retry-After header missing.`);
    }
  }
  // Scenario examples not referenced by operations are also contract material.
  // Match them against their manifest counterpart rather than guessing schemas
  // from an example's name. Each matching schema is checked.
  for (const [name, reference] of Object.entries(doc.components?.examples ?? {})) {
    stats.namedExamples++;
    const example = dereference(reference);
    const matches = fixtureList.filter(f => f.schema_name && isDeepStrictEqual(f.value, example.value));
    requireThat(matches.length > 0, `named example ${name}: no schema-bound manifest counterpart.`);
    for (const schemaName of new Set(matches.map(f => f.schema_name))) validateNamed(schemaName, example.value, `named example ${name}`);
    semantics(example.value, `named example ${name}`);
  }
  return { errors, stats };
}
