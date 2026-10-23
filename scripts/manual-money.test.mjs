import assert from "node:assert/strict";
import test from "node:test";
import { usdInputToMinor, minorToUsdInput } from "../resources/js/dashboard/live/manual-money.ts";

test("administrator USD input converts exact decimal strings without rounding", () => {
  for (const [input, minor] of [["165", 16500], ["165.00", 16500], ["165.25", 16525], ["0.01", 1], ["0.1", 10], [" 165.00 ", 16500], ["99999999.99", 9999999999]]) {
    assert.equal(usdInputToMinor(input), minor, input);
  }
});

test("invalid precision, signs, exponent, separators and out-of-range amounts are rejected", () => {
  for (const input of ["", " ", "0", "0.00", "-1", "+1", "1e2", "165,00", "1,000.00", "1.001", ".50", "1.", "00165", "100000000.00", "NaN", "Infinity"]) {
    assert.equal(usdInputToMinor(input), null, input);
  }
});

test("stored quotes render and round-trip in USD including cents and maximum", () => {
  assert.equal(minorToUsdInput(null), "");
  assert.equal(minorToUsdInput(0), "0.00");
  for (const [minor, dollars] of [[1, "0.01"], [10, "0.10"], [100, "1.00"], [16525, "165.25"], [9999999999, "99999999.99"]]) {
    assert.equal(minorToUsdInput(minor), dollars);
    assert.equal(usdInputToMinor(dollars), minor);
  }
});
