import { describe, it, expect } from 'vitest';
import { nearMinFor, isMobileUA, NEAR_FIELD, MOBILE_NEAR } from '../../../resources/js/voice/stt.js';
describe('round 15: mobile mic gate', () => {
  const android = 'Mozilla/5.0 (Linux; Android 14; SM-A546E) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0 Mobile Safari/537.36';
  const desktop = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/129.0 Safari/537.36';
  it('detects phones', () => { expect(isMobileUA(android)).toBe(true); expect(isMobileUA(desktop)).toBe(false); });
  it('phones get a low near-field gate, desktop unchanged', () => {
    expect(nearMinFor('normal', android)).toBe(MOBILE_NEAR);
    expect(nearMinFor('strict', android)).toBe(MOBILE_NEAR);
    expect(nearMinFor('normal', desktop)).toBe(NEAR_FIELD.normal);
    expect(nearMinFor('far', desktop)).toBe(NEAR_FIELD.far);
  });
});