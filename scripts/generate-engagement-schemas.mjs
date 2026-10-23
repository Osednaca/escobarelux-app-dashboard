import fs from 'node:fs';
import YAML from 'yaml';

// Copy only validation keywords. Synthetic examples never ship in runtime schemas.
const all = YAML.parse(fs.readFileSync(new URL('../openapi.yaml', import.meta.url), 'utf8')).components.schemas;
const output = {};
function copy(value) {
  if (Array.isArray(value)) return value.map(copy);
  if (!value || typeof value !== 'object') return value;
  return Object.fromEntries(Object.entries(value)
    .filter(([key]) => !['examples', 'description', 'title'].includes(key) && !key.startsWith('x-'))
    .map(([key, child]) => [key, key === 'properties'
      ? Object.fromEntries(Object.entries(child).map(([property, schema]) => [property, copy(schema)]))
      : copy(child)]));
}
function add(name) {
  if (output[name]) return;
  output[name] = copy(all[name]);
  function refs(value) {
    if (!value || typeof value !== 'object') return;
    if (value.$ref) add(value.$ref.split('/').at(-1));
    Object.values(value).forEach(refs);
  }
  refs(output[name]);
}
['Product', 'Promotion', 'Membership', 'Package', 'LoyaltyBalance', 'LoyaltyTransaction', 'ReferralSummary', 'AppInboxMessage', 'Popup'].forEach(add);
fs.writeFileSync(new URL('../app/Mobile/Engagement/Contract/schemas.json', import.meta.url), `${JSON.stringify(output, null, 2)}\n`);
