import { readFileSync, mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { spawnSync } from 'node:child_process';
import assert from 'node:assert/strict';
import YAML from 'yaml';
import Ajv2020 from 'ajv/dist/2020.js';
import addFormats from 'ajv-formats';

const root = path.resolve(import.meta.dirname, '..');
const temporary = mkdtempSync(path.join(tmpdir(), 'escobare-runtime-contract-'));
const output = path.join(temporary, 'actual-http.json');
try {
  const php = process.env.PHP_BINARY || (process.platform === 'win32' ? 'C:/xampp/php/php.exe' : 'php');
  const result = spawnSync(php, ['-d', 'allow_url_fopen=0', '-d',
    'disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client',
    'vendor/phpunit/phpunit/phpunit', '--configuration', 'phpunit.xml', '--do-not-cache-result',
    '--filter', 'MobileContractCoverageTest'], {
    cwd: root, encoding: 'utf8', env: { ...process.env, MOBILE_CONTRACT_OUTPUT: output },
  });
  process.stdout.write(result.stdout ?? '');
  process.stderr.write(result.stderr ?? '');
  assert.equal(result.status, 0, 'Isolated HTTP conformance capture failed.');
  const doc = YAML.parse(readFileSync(path.join(root, 'openapi.yaml'), 'utf8'));
  const operations = new Map();
  for (const item of Object.values(doc.paths)) {
    for (const operation of Object.values(item)) {
      if (operation.operationId) operations.set(operation.operationId, operation);
    }
  }
  const ajv = new Ajv2020({ strict: false, allErrors: true, allowUnionTypes: true });
  addFormats(ajv);
  const resolve = value => value?.$ref
    ? value.$ref.slice(2).split('/').reduce((node, segment) => node[segment], doc) : value;
  const records = JSON.parse(readFileSync(output, 'utf8'));
  for (const record of records) {
    const operation = operations.get(record.operation_id);
    assert.ok(operation, `Undocumented operation: ${record.operation_id}`);
    const response = resolve(operation.responses[record.status] ?? operation.responses.default);
    assert.ok(response, `Undocumented status ${record.status}: ${record.operation_id}`);
    if (record.status === 204) {
      assert.equal(record.body, null);
      continue;
    }
    const schema = response.content?.['application/json']?.schema;
    assert.ok(schema, `No response schema: ${record.operation_id}`);
    const validate = ajv.compile({ ...schema, components: { schemas: doc.components.schemas } });
    assert.ok(validate(record.body), `${record.operation_id} (${record.status}): ${ajv.errorsText(validate.errors)}`);
    assert.ok(record.correlation, `Missing correlation header: ${record.operation_id}`);
    if (Object.hasOwn(record.body.meta, 'correlation_id')) {
      assert.equal(record.correlation, record.body.meta.correlation_id, `Correlation mismatch: ${record.operation_id}`);
    }
  }
  assert.equal(new Set(records.map(r => r.operation_id)).size, operations.size);
  console.log(`Runtime contract PASS: ${operations.size} operations, ${records.length} actual HTTP responses.`);
} finally {
  // Only this newly created private directory, never a caller-supplied path.
  rmSync(temporary, { recursive: true, force: true });
}
