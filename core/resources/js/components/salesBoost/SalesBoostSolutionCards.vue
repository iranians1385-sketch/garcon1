<template>
  <section class="solutions">
    <header v-if="!hasRestaurant" class="solutions-head">
      <p class="no-venue"><i class="bx bx-info-circle"></i> برای شروع، ابتدا یک مجموعه ایجاد کنید.</p>
    </header>

    <div class="solution-grid">
      <article class="solution sms">
        <div class="solution-bg">
          <div class="orb orb-a"></div>
          <div class="orb orb-b"></div>
        </div>

        <div class="solution-inner">
          <div class="solution-copy">
            <div class="solution-meta">
              <span class="solution-icon"><i class="bx bx-message-rounded-dots"></i></span>
              <div>
                <h3>کمپین پیامکی</h3>
                <em>اجرای کامل · ما انجام می‌دهیم</em>
              </div>
            </div>
            <p>مخاطب درست، پیام درست — طراحی تا گزارش نتیجه با ماست.</p>
            <ul class="features">
              <li><i class="bx bx-target-lock"></i>هدفمند</li>
              <li><i class="bx bx-edit-alt"></i>متن حرفه‌ای</li>
              <li><i class="bx bx-bar-chart-alt-2"></i>گزارش</li>
            </ul>
            <Link v-if="hasRestaurant" :href="createUrl" class="solution-cta">
              ساخت کمپین <i class="bx bx-left-arrow-alt"></i>
            </Link>
            <span v-else class="solution-locked">ابتدا مجموعه بسازید</span>
          </div>

          <div class="visual mock-sms" aria-hidden="true">
            <div class="phone">
              <div class="phone-notch"></div>
              <div class="phone-screen">
                <div class="sms-header"><i class="bx bx-message-square-dots"></i> پیامک کمپین</div>
                <div class="bubble bubble-1">سلام! این هفته ۲۰٪ تخفیف ویژه داریم 🎉</div>
                <div class="bubble bubble-2">منتظر دیدنتان هستیم ✨</div>
                <div class="bubble bubble-3 dim">مخاطب هدفمند · ۷۵۰ نفر</div>
              </div>
            </div>
          </div>
        </div>
      </article>

      <article class="solution content">
        <div class="solution-bg">
          <div class="orb orb-a"></div>
          <div class="orb orb-b"></div>
        </div>

        <div class="solution-inner">
          <div class="solution-copy">
            <div class="solution-meta">
              <span class="solution-icon"><i class="bx bx-camera-movie"></i></span>
              <div>
                <h3>تولید محتوا</h3>
                <em>تولید و هماهنگی · با شما</em>
              </div>
            </div>
            <p>پست، استوری، عکس منو — تیم ما تولید و آماده انتشار می‌کند.</p>
            <ul class="features">
              <li><i class="bx bx-camera"></i>عکس و ویدیو</li>
              <li><i class="bx bx-pen"></i>کپشن</li>
              <li><i class="bx bx-share-alt"></i>انتشار</li>
            </ul>
            <button v-if="hasRestaurant" type="button" class="solution-cta" @click="$emit('request-content')">
              درخواست محتوا <i class="bx bx-left-arrow-alt"></i>
            </button>
            <span v-else class="solution-locked">ابتدا مجموعه بسازید</span>
          </div>

          <div class="visual mock-content" aria-hidden="true">
            <div class="ig-stack">
              <div class="ig-card back">
                <div class="ig-thumb ig-food"></div>
                <div class="ig-lines"><span></span><span></span></div>
              </div>
              <div class="ig-card front">
                <div class="ig-head"><i class="bx bxl-instagram"></i> پست جدید</div>
                <div class="ig-thumb ig-story"></div>
                <div class="ig-caption">منوی جدید + تخفیف آخر هفته 🔥</div>
              </div>
            </div>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup>
import { Link } from '@inertiajs/inertia-vue3';

defineProps({
  createUrl: { type: String, default: '#' },
  hasRestaurant: { type: Boolean, default: false },
});
defineEmits(['request-content']);
</script>

<style scoped>
.solutions { display: grid; gap: .65rem; }
.no-venue {
  display: inline-flex; align-items: center; gap: .35rem;
  margin: 0; padding: .4rem .65rem;
  border-radius: 10px; background: #fef3c7; color: #92400e; font-size: .7rem;
}

.solution-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: .75rem; }

.solution {
  position: relative;
  overflow: hidden;
  border-radius: 10px;
  transition: transform .2s ease, box-shadow .2s ease;
}
.solution:hover { transform: translateY(-3px); }

.solution-bg { position: absolute; inset: 0; pointer-events: none; }
.orb { position: absolute; border-radius: 50%; filter: blur(36px); opacity: .5; }

.solution-inner {
  position: relative; z-index: 1;
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: center;
  gap: .35rem;
  min-height: 196px;
  padding: 1rem 1rem 1rem 1.15rem;
  color: #fff;
}

.solution-copy { display: grid; gap: .45rem; align-content: center; }

.solution-meta { display: flex; align-items: center; gap: .55rem; }
.solution-icon {
  width: 40px; height: 40px;
  display: grid; place-items: center;
  border-radius: 10px;
  background: rgba(255,255,255,.18);
  backdrop-filter: blur(8px);
  font-size: 1.25rem;
  box-shadow: inset 0 1px 0 rgba(255,255,255,.22);
  flex-shrink: 0;
}
.solution-meta div { display: grid; gap: .08rem; }
.solution h3 { margin: 0; font-size: 1rem; color: #fff; line-height: 1.3; }
.solution-meta em {
  font-style: normal;
  color: rgba(255,255,255,.72);
  font-size: .58rem; font-weight: 700;
}
.solution-copy > p {
  margin: 0;
  color: rgba(255,255,255,.78);
  font-size: .72rem;
  line-height: 1.75;
  max-width: 28ch;
}

.features {
  display: flex; flex-wrap: wrap; gap: .35rem;
  margin: 0; padding: 0; list-style: none;
}
.features li {
  display: inline-flex; align-items: center; gap: .22rem;
  padding: .22rem .45rem;
  border: 1px solid rgba(255,255,255,.2);
  border-radius: 10px;
  background: rgba(255,255,255,.08);
  font-size: .6rem; font-weight: 700;
}
.features li i { font-size: .78rem; opacity: .85; }

.solution-cta {
  display: inline-flex; align-items: center; justify-content: center; gap: .3rem;
  width: fit-content;
  padding: .55rem .85rem;
  border: 0; border-radius: 10px;
  background: #fff;
  font: inherit; font-size: .72rem; font-weight: 900;
  text-decoration: none; cursor: pointer;
  box-shadow: 0 8px 22px rgba(0,0,0,.16);
  transition: transform .15s ease, box-shadow .15s ease;
}
.solution-cta:hover { transform: translateY(-1px); box-shadow: 0 10px 26px rgba(0,0,0,.2); }
.solution-cta i { font-size: 1rem; }
.solution-locked { color: rgba(255,255,255,.7); font-size: .65rem; }

/* Visual mocks — kept as hero accent */
.visual {
  display: grid;
  place-items: center;
  align-self: center;
  padding-inline-end: .15rem;
}

.mock-sms .phone {
  width: 128px; padding: 7px;
  border-radius: 10px;
  background: rgba(255,255,255,.14);
  backdrop-filter: blur(10px);
  box-shadow: 0 16px 40px rgba(0,0,0,.22), inset 0 1px 0 rgba(255,255,255,.28);
  transform: rotate(-5deg) translateY(2px);
  transition: transform .25s ease;
}
.solution.sms:hover .phone { transform: rotate(-2deg) scale(1.04) translateY(0); }
.phone-notch { width: 32px; height: 4px; margin: 0 auto 5px; border-radius: 10px; background: rgba(255,255,255,.28); }
.phone-screen { display: grid; gap: 5px; padding: 7px; border-radius: 10px; background: rgba(255,255,255,.93); }
.sms-header { display: flex; align-items: center; gap: 3px; color: #e32652; font-size: .54rem; font-weight: 800; }
.bubble { padding: 5px 7px; border-radius: 10px; font-size: .54rem; line-height: 1.45; color: #0f172a; }
.bubble-1 { background: rgba(227, 38, 82, 0.12); }
.bubble-2 { background: rgba(227, 38, 82, 0.06); margin-inline-start: 10px; }
.bubble-3 { background: #f1f5f9; color: #64748b; font-size: .48rem; text-align: center; }

.mock-content .ig-stack { position: relative; width: 148px; height: 124px; }
.ig-card {
  position: absolute; width: 118px;
  padding: 7px; border-radius: 10px;
  background: rgba(255,255,255,.93);
  box-shadow: 0 14px 34px rgba(0,0,0,.18);
}
.ig-card.back { top: 4px; right: 0; transform: rotate(7deg); opacity: .72; }
.ig-card.front { bottom: 0; left: 0; transform: rotate(-4deg); transition: transform .25s ease; }
.solution.content:hover .ig-card.front { transform: rotate(-1deg) scale(1.05); }
.ig-head { display: flex; align-items: center; gap: 3px; margin-bottom: 4px; color: #6d28d9; font-size: .54rem; font-weight: 800; }
.ig-thumb { height: 46px; border-radius: 10px; margin-bottom: 4px; }
.ig-food { background: linear-gradient(135deg, #fde68a, #f97316); }
.ig-story { background: linear-gradient(135deg, #c4b5fd, #7c3aed); }
.ig-lines span { display: block; height: 3px; margin-bottom: 3px; border-radius: 10px; background: #e2e8f0; }
.ig-lines span:last-child { width: 58%; }
.ig-caption { color: #334155; font-size: .52rem; line-height: 1.45; }

/* Themes */
.solution.sms {
  background: linear-gradient(135deg, #042f4a 0%, #e32652 50%, #e32652 100%);
  box-shadow: 0 14px 36px rgba(3,105,161,.22);
}
.solution.sms .orb-a { width: 120px; height: 120px; top: -30px; left: -20px; background: #e32652; }
.solution.sms .orb-b { width: 90px; height: 90px; bottom: -10px; right: 30%; background: #e83d64; }
.solution.sms .solution-cta { color: #e32652; }

.solution.content {
  background: linear-gradient(135deg, #3b0764 0%, #6d28d9 50%, #a855f7 100%);
  box-shadow: 0 14px 36px rgba(109,40,217,.22);
}
.solution.content .orb-a { width: 120px; height: 120px; top: -25px; right: -15px; background: #c084fc; }
.solution.content .orb-b { width: 85px; height: 85px; bottom: -8px; left: 25%; background: #7c3aed; }
.solution.content .solution-cta { color: #6d28d9; }

@media (max-width: 900px) {
  .solution-grid { grid-template-columns: 1fr; }
}

@media (max-width: 480px) {
  .solution-inner {
    grid-template-columns: minmax(0, 1fr) 108px;
    min-height: 178px;
    padding: .85rem .75rem .85rem .95rem;
  }
  .solution-copy > p { max-width: none; font-size: .68rem; }
  .mock-sms .phone { width: 108px; padding: 6px; }
  .mock-content .ig-stack { width: 118px; height: 108px; }
  .ig-card { width: 102px; padding: 6px; }
  .ig-thumb { height: 38px; }
}
</style>
