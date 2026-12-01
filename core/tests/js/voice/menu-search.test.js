import { describe, expect, it } from 'vitest';
import {
  menuItemMatchesQuery,
  normalizeSearchText,
} from '../../../resources/js/utils/menuItemSearch';

describe('public menu search normalization', () => {
  it('ignores kashida, punctuation, ZWNJ, and Persian/Arabic letter variants', () => {
    expect(normalizeSearchText('پیتـ!ـزا کـشیده'))
      .toBe('پیتزا کشیده');
    expect(normalizeSearchText('چــاي! عربی'))
      .toBe('چای عربی');
    expect(normalizeSearchText('نمــک، نمک'))
      .toBe('نمک نمک');
  });

  it('finds stretched and punctuated item names', () => {
    const menu = {
      id: 1,
      name: 'چای! سیاهـ',
      description: 'بدون شکر',
    };

    expect(menuItemMatchesQuery(menu, 'چـــای سیاه')).toBe(true);
    expect(menuItemMatchesQuery(menu, 'چای، سیاه')).toBe(true);
  });

  it('matches Persian and Arabic digit variants', () => {
    const menu = { id: 2, name: 'آیس آمریکانو', description: 'سایز ۲۰' };
    expect(menuItemMatchesQuery(menu, '٢٠')).toBe(true);
  });
});
