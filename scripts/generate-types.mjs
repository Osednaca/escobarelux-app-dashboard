import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import openapiTS, { astToString } from 'openapi-typescript';

export const root = fileURLToPath(new URL('../', import.meta.url));
export const output = new URL('../contracts/mobile-api.d.ts', import.meta.url);

export async function generateTypes({ check = false } = {}) {
  const ast = await openapiTS(new URL('../openapi.yaml', import.meta.url));
  const contents = '// Generated from openapi.yaml using pinned openapi-typescript. Do not edit.\n' + astToString(ast);
  if (check) {
    const saved = await readFile(output, 'utf8');
    if (saved.replaceAll('\r\n', '\n') !== contents.replaceAll('\r\n', '\n')) {
      throw new Error('Generated mobile DTOs are stale. Run npm run contract:types.');
    }
  } else {
    await mkdir(new URL('../contracts/', import.meta.url), { recursive: true });
    await writeFile(output, contents);
  }
  return contents.split('\n').length;
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  const lines = await generateTypes();
  console.log(`Generated contracts/mobile-api.d.ts (${lines} lines).`);
}
