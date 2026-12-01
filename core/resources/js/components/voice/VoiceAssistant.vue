<template>
  <Teleport to="body">
    <div
      class="gva"
      :data-theme="theme"
      :class="[`gva--${state}`, { 'gva--open': open, 'gva--reduced': reducedMotion }]"
      :style="{ '--gva-bottom': bottomOffset, '--gva-level': level.toFixed(3) }"
      dir="rtl"
    >
      <Transition name="gva-scrim">
        <div v-if="open" class="gva-backdrop" aria-hidden="true" @click="close" />
      </Transition>

      <Transition name="gva-pop">
        <section ref="panelElement" v-if="open" class="gva-panel" :class="{ 'has-chat': messages.length || showCard || state === 'error' || state === 'loading' }" role="dialog" aria-modal="true" aria-labelledby="gva-title" @keydown.esc.stop="onEscape" @keydown.tab="trapPanelTab">
          <div class="gva-aura" aria-hidden="true" />
          <header class="gva-head">
            <div class="gva-head__persona">
              <span class="gva-head__avatar" aria-hidden="true"><span class="gva-cloudmark" /></span>
              <div>
                <strong id="gva-title">دستیار گارسون</strong>
                <span class="gva-badge" :title="engineHint"><span class="gva-badge__dot" />{{ engineBadge }}</span>
              </div>
            </div>
            <div class="gva-head__actions">
              <Transition name="gva-fade" mode="out-in"><span :key="orbState" class="gva-statechip" :class="`is-${orbState}`">{{ stateLabel }}</span></Transition>
              <button type="button" class="gva-iconbtn gva-closebtn" aria-label="بستن دستیار" title="بستن" @click="close"><X class="gva-ic" /></button>
            </div>
          </header>

          <!-- «+» sheet: examples + settings -->
          <Transition name="gva-sheet">
          <div v-if="showSettings" class="gva-settings">
            <p class="gva-sheet__title">نمونه دستورها</p>
            <div class="gva-chips gva-chips--examples">
              <button v-for="ex in examples" :key="ex" type="button" class="gva-chip gva-chip--soft" @click="showSettings = false; runText(ex)">«{{ ex }}»</button>
            </div>
            <p class="gva-sheet__title">تنظیمات</p>
            <label class="gva-switch"><input v-model="settings.autoCommit" type="checkbox"><span>ثبت خودکار وقتی مطمئن است ({{ fa(settings.autoCommitSeconds) }} ثانیه؛ «نه/صبر کن» متوقف می‌کند)</span></label>
              <label class="gva-switch"><input v-model="settings.autoConfirm" type="checkbox"><span>تایید خودکار پس از {{ fa(settings.autoConfirmSeconds) }} ثانیه</span></label>
            <label v-if="isDeveloperMode" class="gva-switch"><input v-model="settings.hybrid" type="checkbox"><span>دقت بیشتر: دو مسیر تشخیص هم‌زمان (پردازش بیشتر)</span></label>
            <label class="gva-switch gva-switch--select"><span>مکث مجاز قبل از پایان</span>
              <select v-model.number="settings.silenceMs"><option :value="2000">کوتاه</option><option :value="3000">معمولی</option><option :value="4500">طولانی</option></select>
            </label>
            <label class="gva-switch"><input v-model="settings.handsFree" type="checkbox"><span>تایید بدون دست: بعد از کارت، «آره/بفرست/نه/لغو» را خودکار گوش بده</span></label>
            <label class="gva-switch"><input v-model="settings.conversation" type="checkbox"><span>حالت گفتگو: بعد از هر سؤال/کارت دوباره گوش بده («آره»، «نه میز پنج»)</span></label>
            <label class="gva-switch"><input v-model="settings.askCustomer" type="checkbox"><span>برای سفارش جدید اسم/شماره مشتری را بپرس (باشگاه مشتریان)</span></label>
            <label class="gva-switch"><input v-model="settings.voiceFollowUp" type="checkbox"><span>پرسیدن انتخاب‌های لازم با صدا («کدوم سایز؟»)</span></label>
            <label class="gva-switch"><input v-model="settings.askPriced" type="checkbox"><span>همیشه گزینه‌های قیمت‌دار را بپرس (پیش‌فرض قبول نشود)</span></label>
            <label class="gva-switch"><input v-model="settings.speak" type="checkbox" :disabled="!hasVoice"><span>پاسخ صوتی{{ hasVoice ? '' : ' (صدای فارسی روی این دستگاه نیست)' }}</span></label>
            <label class="gva-switch"><input v-model="settings.onlineFallback" type="checkbox" :disabled="!webSpeechAvailable"><span>پشتیبان آنلاین (ممکن است صدا از دستگاه خارج شود){{ webSpeechAvailable ? '' : ' (در دسترس نیست)' }}</span></label>
            <template v-if="isDeveloperMode">
              <label class="gva-switch gva-switch--select"><span>میکروفون</span>
                <select v-model="settings.micProfile"><option value="clean">محیط شلوغ (حذف نویز مرورگر + حذف نویز روی دستگاه)</option><option value="auto">ملایم (فقط حذف نویز روی دستگاه)</option><option value="raw">خام (بدون پردازش)</option></select>
              </label>
              <label class="gva-switch gva-switch--select"><span>موتور تشخیص صدا</span>
                <select v-model="settings.sttEngine"><option value="auto">خودکار (Vosk؛ شروع سریع و آفلاین)</option><option value="shenava">شنوا — دقیق‌تر (دانلود اولیه ~۲۱۹ مگ، آفلاین)</option><option value="vosk">Vosk — سبک و سریع</option></select>
              </label>
              <label class="gva-field"><span>حساسیت به صدای دور</span>
                <select v-model="settings.nearField"><option value="strict">فقط صدای نزدیک (خیلی شلوغ)</option><option value="normal">معمولی</option><option value="far">صدای دورتر هم</option></select>
              </label>
            </template>
            <label class="gva-switch"><input v-model="settings.sounds" type="checkbox"><span>صداهای کوتاه رابط</span></label>
            <template v-if="isDeveloperMode">
              <label class="gva-switch"><input v-model="settings.captureAudio" type="checkbox"><span>ذخیره نمونهٔ صدا روی سرور مجموعه (فقط برای ارزیابی توسعه)</span></label>
              <p class="gva-muted">{{ ctx?.ai?.gisoo ? `اعتبارسنجی AI فعال است (${ctx.ai.model}) و فقط گفتارهای مبهم را بررسی می‌کند؛ اجرای هر دستور همچنان با تایید شماست.` : 'اعتبارسنجی AI خاموش است؛ تشخیص دستور به‌صورت محلی انجام می‌شود.' }}</p>
              <p class="gva-muted">میانبر توسعه: <kbd>Alt</kbd>+<kbd>V</kbd> (نگه دارید برای «فشار و صحبت»).</p>
            </template>
            <p v-else class="gva-muted">گفتار به‌صورت پیش‌فرض روی همین دستگاه پردازش می‌شود.</p>
          </div>
          </Transition>

          <div ref="chatScroll" class="gva-body" aria-live="polite">
            <div class="gva-workspace">
              <!-- Voice service home -->
              <div v-if="!messages.length && state === 'idle'" class="gva-idle">
                <div class="gva-idle__lead">
                  <span class="gva-idle__avatar" aria-hidden="true"><span class="gva-cloudmark" /></span>
                  <div>
                    <p class="gva-idle__eyebrow">فضای کاری صوتی گارسون</p>
                    <p class="gva-strong">همه‌چیز آماده است</p>
                    <p class="gva-muted">با گفتن یک دستور، سفارش‌ها را ساده و سریع مدیریت کنید.</p>
                  </div>
                </div>
                <div class="gva-idle__examples">
                  <span class="gva-idle__eyebrow">برای شروع، مثلا بگویید</span>
                  <div class="gva-idle__quick">
                    <button v-for="ex in examples.slice(0, 3)" :key="ex" type="button" class="gva-chip gva-chip--soft" @click="showSettings = false; runText(ex)">{{ ex }}</button>
                  </div>
                </div>
              </div>

              <!-- Recognition and service updates -->
              <TransitionGroup name="gva-bubble"><div v-for="m in messages" :key="m.id" class="gva-msg" :class="[`gva-msg--${m.role}`, m.tone && `is-${m.tone}`]">{{ fa(m.text) }}</div></TransitionGroup>

              <!-- Loading model -->
              <div v-if="state === 'loading'" class="gva-loading gva-msg gva-msg--bot">
                <div class="gva-progress" :class="{ 'is-indeterminate': progress.ratio == null }"><span :style="{ width: `${Math.round((progress.ratio || 0) * 100)}%` }" /></div>
                <p class="gva-strong">{{ progress.phase === 'download' ? 'دریافت مدل گفتار فارسی (فقط بار اول)' : 'آماده‌سازی موتور گفتار…' }}</p>
                <p v-if="progress.phase === 'download' && progress.total" class="gva-muted">{{ fa(mb(progress.loaded)) }} از {{ fa(mb(progress.total)) }} مگابایت</p>
              </div>

            <!-- Confirmation / read card -->
            <div v-if="showCard" class="gva-card gva-msg gva-msg--bot" :class="{ 'is-danger': plan.danger, 'is-dim': state === 'ask', 'is-compact': countdown > 0, [`is-conf-${confLevel}`]: confLevel && state === 'confirm' }" @click="onCardTap">
              <div v-if="countdown > 0" class="gva-commit" role="status" aria-live="polite">
                <span class="gva-commit__bar"><span :style="{ transform: `scaleX(${countdownRatio})` }" /></span>
                <span class="gva-commit__txt">ثبت خودکار تا {{ fa(countdown) }} ثانیه — بزنید تا الان ثبت شود · «نه» یا «صبر کن» برای توقف</span>
              </div>
              <div class="gva-card__top">
                <span class="gva-verb">{{ plan.verb }}</span>
                <span class="gva-card__title">{{ fa(plan.title) }}</span>
              </div>
              <p v-if="canFollowUp && editableItems.some((it) => it.groups?.length)" class="gva-muted">گزینه‌های هر محصول همیشه در همین کارت نمایش داده می‌شوند؛ برای تغییرشان با صدا بگویید یا از گزینه‌های زیر استفاده کنید.</p>

              <ul v-if="editableItems.length" class="gva-lines">
                <li v-for="(it, idx) in editableItems" :key="`${idx}-${it.menuId}`" class="gva-line">
                  <div class="gva-line__main">
                    <div class="gva-qty">
                      <button type="button" aria-label="کم" :disabled="it.qty <= 1" @click="bumpQty(idx, -1)"><Minus class="gva-ic" /></button>
                      <span>{{ fa(it.qty) }}</span>
                      <button type="button" aria-label="زیاد" :disabled="it.qty >= 99" @click="bumpQty(idx, 1)"><Plus class="gva-ic" /></button>
                    </div>
                    <span class="gva-line__name">{{ it.name }}<small v-if="itemSummary(it)"> · {{ itemSummary(it) }}</small></span>
                    <span v-if="it.unitPrice" class="gva-line__price">{{ money(it.unitPrice * it.qty) }}</span>
                    <button type="button" class="gva-iconbtn gva-iconbtn--sm" title="حذف این ردیف" @click="dropItem(idx)"><X class="gva-ic" /></button>
                  </div>
                  
                  <div v-for="g in visibleGroups(it, idx)" :key="g.id" class="gva-chips gva-group" :class="{ 'is-missing': g.missing }">
                    <span class="gva-chips__label">{{ g.title }}{{ g.missing ? '؟' : '' }}</span>
                    <button
                      v-for="o in g.options" :key="o.idx" type="button" class="gva-chip gva-chip--soft"
                      :class="{ 'is-active': g.selected === o.idx }" :disabled="!o.enabled" :aria-pressed="g.selected === o.idx"
                      @click="pickOption(idx, g.id, o.idx)"
                    >{{ fa(o.label) }}<small v-if="o.delta"> +{{ money(o.delta) }}</small></button>
                    <button v-if="canFollowUp" type="button" class="gva-chip gva-chip--mic" :class="{ 'is-listening': followUp && followUp.groupId === g.id && followUp.idx === idx }" :aria-label="`انتخاب صوتی ${g.title} برای ${it.name}`" :title="`انتخاب یا تغییر ${g.title} با صدا`" @click="askByVoice(idx, g.id)"><Mic class="gva-ic" /></button>
                  </div>
                  <template v-if="!it.needsChoice?.length">
                    <div v-for="sec in it.extrasView" :key="sec.id" class="gva-chips gva-group">
                      <span class="gva-chips__label">{{ sec.title }}<small v-if="sec.max"> (حداکثر {{ fa(sec.max) }})</small></span>
                      <button v-for="e in sec.items" :key="e.id" type="button" class="gva-chip gva-chip--soft" :class="{ 'is-active': e.selected }" :aria-pressed="e.selected" @click="toggleExtra(idx, e.id)">
                        {{ e.title }}<small v-if="e.price"> +{{ money(e.price) }}</small>
                      </button>
                    </div>
                  </template>
                  <div v-if="it.ambiguous && it.candidates?.length" class="gva-chips gva-chips--cands">
                    <span class="gva-chips__label">منظورتان کدام است؟</span>
                    <button v-for="c in it.candidates" :key="c.menuId" type="button" class="gva-chip" :class="{ 'is-active': c.menuId === it.menuId }" @click="chooseCandidate(idx, c)">{{ c.name }}</button>
                  </div>
                </li>
              </ul>
              <ul v-else class="gva-lines gva-lines--plain">
                <li v-for="(l, i) in plan.lines" :key="i">{{ fa(l) }}</li>
              </ul>
              <p v-if="plan.meta" class="gva-muted">{{ plan.meta }}</p>
              <p v-if="state === 'confirm' && cmd?.customer && editableItems.length" class="gva-muted">مشتری: {{ cmd.customer.name || 'بی‌نام' }} {{ fa(cmd.customer.phone || '') }}{{ cmd.customer.loyalty ? ' · باشگاه' : '' }}</p>

              <div v-if="state === 'confirm' && needsTable" class="gva-chips">
                <span class="gva-chips__label">{{ plan.badTable ? `میز ${fa(plan.badTable)} نیست؛ کدام میز؟` : 'برای کدام میز؟' }}</span>
                <button v-for="t in tableChoices" :key="t.key" type="button" class="gva-chip" @click="chooseTable(t)">{{ fa(t.label) }}</button>
              </div>

              <p v-if="followUp" class="gva-follow"><span class="gva-dot" /> {{ followUp.prompt }} <em v-if="partial">«{{ partial }}»</em></p>
              <p v-if="warning" class="gva-warn"><TriangleAlert class="gva-ic" /> {{ warning }}</p>
              <p v-if="transcript && state === 'confirm'" class="gva-heard">شنیدم: «{{ transcript }}» <button type="button" class="gva-linkbtn" @click="startEdit">اصلاح</button></p>
              <div v-if="state === 'confirm' && cmd?.alternatives?.length" class="gva-chips">
                <span class="gva-chips__label">یا منظورتان این بود؟</span>
                <button v-for="a in cmd.alternatives" :key="a.text" type="button" class="gva-chip gva-chip--soft" @click="useAlternative(a.text)">«{{ a.text }}»</button>
              </div>

              <div v-if="state === 'confirm'" class="gva-actions">
                <button ref="confirmBtn" type="button" class="gva-btn gva-btn--primary" :class="{ 'gva-btn--danger': plan.danger }" :disabled="busy || !canConfirm" @click="confirm">
                  <span v-if="countdown > 0" class="gva-countdown" :style="{ '--p': countdownRatio }">{{ fa(countdown) }}</span>
                  <Check v-else class="gva-ic" />
                  تایید
                </button>
                <button type="button" class="gva-btn" @click="startEdit">ویرایش</button>
                <button type="button" class="gva-btn gva-btn--ghost" @click="cancel">لغو</button>
              </div>
              <div v-else-if="state === 'read'" class="gva-actions">
                <button v-if="hasVoice" type="button" class="gva-btn" @click="say(plan.speak, true)"><Volume2 class="gva-ic" /> بخوان</button>
                <button type="button" class="gva-btn gva-btn--ghost" @click="reset">باشه</button>
              </div>
            </div>


              <!-- Assistant question: option cards (1–9 on keyboard / voice) + free field for customer -->
              <div v-if="dialogAsk && state !== 'executing'" class="gva-ask" :class="`gva-ask--${dialogAsk.kind}`">
                <VoiceCustomerField v-if="askHasField" ref="fieldInput" :key="dialogAsk.prompt" :lookup="lookupCustomers" :busy="busy" :skippable="dialogAsk.kind === 'customer'" @answer="answerCustomer" @skip="answerChip({ label: 'رد کن', value: 'skip' })" />
                <TransitionGroup v-if="choiceCards.length" tag="div" name="gva-opt" appear class="gva-choices" :class="`is-${choiceLayoutName}`" role="listbox" :aria-label="dialogAsk.prompt">
                  <button
                    v-for="c in choiceCards" :key="`${dialogAsk.kind}-${c.n}-${c.title}`" type="button" role="option" class="gva-opt"
                    :class="[`gva-opt--${c.tone}`, { 'is-picked': pickedN === c.n, 'has-thumb': c.image, 'has-icon': !c.image && choiceIcon(c.icon) }]" :style="{ '--d': c.n }"
                    :aria-selected="pickedN === c.n" :disabled="busy" @click="pickCard(c)"
                  >
                    <span class="gva-opt__num">{{ fa(c.n) }}</span>
                    <span class="gva-opt__thumb" aria-hidden="true">
                      <img v-if="c.image" :src="c.image" alt="" loading="lazy" @error="(e) => (e.target.style.display = 'none')">
                      <component :is="choiceIcon(c.icon)" v-else-if="choiceIcon(c.icon)" class="gva-ic" />
                      <span v-else>{{ c.initial }}</span>
                    </span>
                    <span class="gva-opt__body">
                      <span class="gva-opt__title">{{ fa(c.title) }}</span>
                      <span v-if="c.sub" class="gva-opt__sub">{{ fa(c.sub) }}</span>
                    </span>
                    <span v-if="c.price" class="gva-opt__price">{{ c.plus ? '+' : '' }}{{ money(c.price) }}</span>
                    <span class="gva-opt__check" aria-hidden="true"><Check class="gva-ic" /></span>
                  </button>
                </TransitionGroup>
                <button type="button" class="gva-ask__cancel" @click="onEscape"><X class="gva-ic" /> لغو</button>
              </div>
              <p v-if="warning && state === 'ask'" class="gva-warn"><TriangleAlert class="gva-ic" /> {{ warning }}</p>

              <div v-if="state === 'processing' || state === 'executing'" class="gva-typing" role="status">
                <span /><span /><span /> <small class="gva-muted">{{ state === 'executing' ? 'در حال انجام…' : 'در حال فکر…' }}</small>
              </div>

              <!-- Done -->
              <div v-if="state === 'done' && undoFn" class="gva-done">
                <button type="button" class="gva-btn" :disabled="busy" @click="undo"><Undo2 class="gva-ic" /> بازگردانی <small>({{ fa(undoLeft) }})</small></button>
              </div>

              <!-- Error -->
              <div v-if="state === 'error'" class="gva-error gva-msg gva-msg--bot is-error">
                <p class="gva-strong"><CircleAlert class="gva-ic" /> {{ fa(error.title) }}</p>
                <p v-if="error.detail" class="gva-muted">{{ error.detail }}</p>
                <div class="gva-actions">
                  <button v-if="error.resubmit" type="button" class="gva-btn gva-btn--primary" :disabled="busy" @click="resubmit"><SendHorizontal class="gva-ic" /> ارسال دوباره</button>
                  <button v-if="error.retry" type="button" class="gva-btn" :class="{ 'gva-btn--primary': !error.resubmit }" @click="startListening()"><Mic class="gva-ic" /> دوباره</button>
                  <button v-if="transcript" type="button" class="gva-btn" @click="startEdit">اصلاح متن</button>
                  <button type="button" class="gva-btn gva-btn--ghost" @click="softReset">بستن پیام</button>
                </div>
              </div>
            </div>
          </div>

          <!-- Voice controls -->
          <div class="gva-stage" :class="{ 'is-manual': manualAsk }">
            <Transition name="gva-fade"><p v-if="manualAsk" class="gva-manual-tag"><MicOff class="gva-ic" /> میکروفون خاموش — اینجا تایپ کنید</p></Transition>
            <button
              type="button" class="gva-sphere" :class="`is-${orbState}`"
              :aria-label="state === 'listening' ? 'پایان گوش دادن' : 'صحبت کنید'"
              @pointerdown="onOrbDown" @pointerup="onOrbUp" @pointercancel="onOrbUp" @contextmenu.prevent
              @keydown.enter.prevent="toggleListening" @keydown.space.prevent="toggleListening"
            >
              <span class="gva-sphere__halo" />
              <span class="gva-sphere__body">
                <span class="gva-cloud gva-cloud--1" /><span class="gva-cloud gva-cloud--2" /><span class="gva-cloud gva-cloud--3" />
                <span class="gva-sphere__sheen" />
              </span>
            </button>
            <Transition name="gva-fade" mode="out-in">
              <p :key="captionKey" class="gva-caption" :class="{ 'is-live': !!partial }">{{ caption }}</p>
            </Transition>
            <Transition name="gva-pop">
              <button v-if="state === 'listening'" type="button" class="gva-donebtn" @click="finishUtterance"><Check class="gva-ic" /> تموم شد</button>
            </Transition>
          </div>

          <!-- Slim bottom bar -->
          <form class="gva-bar" @submit.prevent="submitTyped">
            <button type="button" class="gva-barbtn" :class="{ 'is-on': showSettings }" :aria-pressed="showSettings" title="نمونه‌ها و تنظیمات" @click="showSettings = !showSettings"><Plus class="gva-ic" /></button>
            <input ref="typeInput" v-model="typed" type="text" inputmode="text" autocomplete="off" enterkeyhint="send" :placeholder="editing ? 'متن را اصلاح کنید و Enter بزنید' : (dialogAsk ? dialogAsk.prompt : 'بنویسید…')" aria-label="دستور متنی">
            <Transition name="gva-fade">
              <button v-if="typed.trim()" type="submit" class="gva-barbtn gva-barbtn--send" :disabled="busy" title="ارسال"><SendHorizontal class="gva-ic" /></button>
            </Transition>
            <button type="button" class="gva-barbtn" :class="{ 'is-muted': muted }" :aria-pressed="muted" :title="muted ? 'روشن کردن میکروفون' : 'قطع میکروفون'" @click="toggleMute"><MicOff v-if="muted" class="gva-ic" /><Mic v-else class="gva-ic" /></button>
            <button type="button" class="gva-barbtn gva-barbtn--close" title="بستن (Esc)" @click="close"><X class="gva-ic" /></button>
          </form>
        </section>
      </Transition>

      <!-- Floating orb (opens the assistant; hidden while the full-screen chat is open) -->
      <button
        v-show="!open"
        type="button"
        ref="launcherElement"
        class="gva-orb"
        :class="{ 'is-listening': state === 'listening', 'is-busy': state === 'loading' || state === 'processing' || state === 'executing' }"
        :aria-label="state === 'listening' ? 'پایان گوش دادن' : 'دستیار صوتی (Alt+V)'"
        :title="state === 'listening' ? 'پایان' : 'دستیار صوتی — بزنید یا نگه دارید (Alt+V)'"
        @pointerdown="onOrbDown"
        @pointerup="onOrbUp"
        @pointercancel="onOrbUp"
        @contextmenu.prevent
        @keydown.enter.prevent="toggleListening"
        @keydown.space.prevent="toggleListening"
      >
        <span class="gva-orb__ring" />
        <span class="gva-orb__glow" />
        <span class="gva-cloud gva-cloud--1" /><span class="gva-cloud gva-cloud--2" />
        <LoaderCircle v-if="state === 'loading' || state === 'processing' || state === 'executing'" class="gva-ic gva-spin" />
        <Mic v-else class="gva-ic" />
        <svg v-if="state === 'loading' && progress.ratio != null" class="gva-orb__progress" viewBox="0 0 36 36" aria-hidden="true">
          <circle cx="18" cy="18" r="16.5" :style="{ strokeDashoffset: 103.7 * (1 - progress.ratio) }" />
        </svg>
      </button>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, shallowRef, watch } from 'vue';
import { ShoppingBag, Truck } from '@lucide/vue';
import { ArrowLeftRight, Banknote, NotebookPen, Phone, Split, UserRound, UserRoundPlus, CreditCard } from '@lucide/vue';
import VoiceCustomerField from './VoiceCustomerField.vue';
import { assessConfidence, lowHint, STOP_RE } from '../../voice/confidence.js';
import { createStepGate, canCommit } from '../../voice/flow.js';
import { choiceLayout, choiceView, parseCustomerInput, isManualAsk } from '../../voice/choices.js';
import { Check, CircleAlert, LoaderCircle, Mic, MicOff, Minus, Plus, SendHorizontal, Settings, Sparkles, TriangleAlert, Undo2, Volume2, X } from '@lucide/vue';
import axios from 'axios';
import { createNlu, isStandaloneConfirmation, CONFIRM_WORDS, CONFIRM_CANCEL_RE, commandGuard } from '../../voice/nlu.js';
import { applyActiveDraftCorrection, createDialog } from '../../voice/dialog.js';
import { faDigits, normalizeFa } from '../../voice/text.js';
import { buildPlan, fetchContext, logOutcome, PlanError, itemSummary } from '../../voice/executor.js';
import { supportsShenava, shouldUseShenava, isShenavaInstalled, loadShenavaModel, startShenavaSession } from '../../voice/stt-shenava.js';
import {
  hasWebSpeech, isModelInstalled, loadVoskModel, persianVoice, speak, speakAndWait,
  startVoskSession, startWebSpeechSession, supportsVosk, isMobileUA, encodeWav, confidenceAfterUnknowns, isReliableTranscription,
  primeAudio,
} from '../../voice/stt.js';

const props = defineProps({
  contextUrl: { type: String, required: true },
  /** Order currently open on the page (sheet / modal) → «به این سفارش …» */
  currentOrderId: { type: [Number, String], default: null },
  bottomOffset: { type: String, default: '1rem' },
});
const emit = defineEmits(['executed']);

const SETTINGS_KEY = 'garcon.voice.settings';
const CONTEXT_TTL = 15000;
const UNDO_SECONDS = 5;
const HOLD_MS = 380;
const examples = ['میز چهار دو تا لاته', 'میز پنج پرداخت شد', 'سفارش میز سه رو بفرست آماده‌سازی', 'یادداشت میز دو بدون یخ', 'وضعیت میز پنج'];

/* ---------------------------------------------------------------- state */
const open = ref(false);
const state = ref('idle'); // idle | loading | listening | processing | confirm | read | executing | done | error
const showSettings = ref(false);
const partial = ref('');
const transcript = ref('');
const level = ref(0);
const progress = reactive({ phase: 'prepare', loaded: 0, total: 0, ratio: null });
const error = reactive({ title: '', detail: '', retry: false, resubmit: false });
const expanded = reactive({});
const followUp = ref(null); // { idx, groupId, prompt, tries }
const plan = shallowRef(null);
const cmd = ref(null);
const warning = ref('');
const typed = ref('');
const editing = ref(false);
const busy = ref(false);
const pushToTalk = ref(false);
const countdown = ref(0);
const confLevel = ref('');
const gate = createStepGate(); // every user action / dialog transition bumps it; late async results of an older step are dropped // explicit | high | medium | low
const manualAsk = computed(() => state.value === 'ask' && isManualAsk(dialogAsk.value?.kind));
const countdownRatio = ref(1);
const doneText = ref('');
const undoFn = shallowRef(null);
const undoLeft = ref(0);
const theme = ref('light');
const reducedMotion = ref(false);
const hasVoice = ref(false);
const webSpeechAvailable = hasWebSpeech();
const confirmBtn = ref(null);
const typeInput = ref(null);
const panelElement = ref(null);
const launcherElement = ref(null);
const messages = ref([]); // chat bubbles {id, role: 'user'|'bot', text, tone}
const dialogAsk = ref(null);
const aiClarification = ref(null);
/* ---- choice cards + customer field (round 10) ---- */
const FIELD_KINDS = ['customer', 'open_account'];
const askField = ref('');
const fieldTried = ref(false);
const fieldInput = ref(null);
const pickedN = ref(0);
const askHasField = computed(() => FIELD_KINDS.includes(dialogAsk.value?.kind));
const fieldParsed = computed(() => parseCustomerInput(askField.value));
const choiceCards = computed(() => {
  const a = dialogAsk.value; if (!a?.chips?.length) return [];
  return a.chips.map((ch, i) => choiceView(ch, i)).filter((c, i) => !(a.kind === 'customer' && a.chips[i].value === 'skip'));
});
const choiceLayoutName = computed(() => choiceLayout(choiceCards.value.length));
const CHOICE_ICONS = { card_transfer: ArrowLeftRight, pos: CreditCard, cash: Banknote, open_account: NotebookPen, split: Split, user: UserRound, plus: UserRoundPlus, takeaway: ShoppingBag, delivery: Truck };
const choiceIcon = (k) => (k && CHOICE_ICONS[k]) || null;
watch(dialogAsk, (a) => {
  if (a && isManualAsk(a.kind) && (state.value === 'listening' || session)) { abortSession(); if (state.value === 'listening') state.value = 'ask'; } // drop, never parse speech into the typed step
  pickedN.value = 0; askField.value = ''; fieldTried.value = false;
  if (a && FIELD_KINDS.includes(a.kind) && typeof window !== 'undefined' && window.matchMedia?.('(pointer: fine)').matches) nextTick(() => fieldInput.value?.focus?.());
});
function pickCard(c) {
  if (busy.value) return;
  const chip = dialogAsk.value?.chips?.[c.n - 1]; if (!chip) return;
  pickedN.value = c.n;
  answerChip(chip);
}
function answerCustomer(c) {
  if (busy.value || !c) return;
  const label = [c.name, c.phone && faDigits(c.phone)].filter(Boolean).join(' ');
  if (dialogAsk.value?.kind === 'open_account') { runText(label || c.phone || c.name, { engine: 'text', typedField: 'customer' }); return; }
  // engine 'manual': typed, but the conversation (listening) resumes for the next step like after a spoken answer
  runText('', { choice: c, label, engine: settings.conversation ? 'manual' : 'text' });
}
function submitAskField() {
  fieldTried.value = true;
  const r = fieldParsed.value;
  if (!r?.valid || busy.value) return;
  askField.value = '';
  runText(r.text, { engine: 'text', typedField: r.kind });
} // question the dialog manager is waiting on {kind, prompt, chips}
const chatScroll = ref(null);
let msgId = 0; let lastInputVoice = false; let lastUtteranceId = null;
let listenMode = 'command'; let confirmTries = 0; let repeatAsked = 0; let correctionPrefix = '';
const muted = ref(false);
const speaking = ref(false);

const isDeveloperMode = import.meta.env.DEV;
const settings = reactive({
  autoConfirm: false, autoConfirmSeconds: 3, autoCommit: false, autoCommitSeconds: 3, speak: true, onlineFallback: false, voiceFollowUp: true, askPriced: false,
  silenceMs: 3000, conversation: true, askCustomer: true, sounds: true, captureAudio: false,
  micProfile: isMobileUA() ? 'auto' : 'clean', nearField: 'normal', handsFree: true, v: 6,
  hybrid: !isMobileUA() && (typeof navigator !== 'undefined' && (navigator.hardwareConcurrency || 4) >= 4), sttEngine: 'auto',
});
try {
  const stored = JSON.parse(localStorage.getItem(SETTINGS_KEY) || '{}');
  // v2 migration: customer question, noise-robust mic profile and hands-free confirm became defaults
  if (!stored.v || stored.v < 2) { delete stored.askCustomer; delete stored.micProfile; stored.v = 2; }
  if (!stored.v || stored.v < 4) { stored.autoCommit = false; stored.autoConfirm = false; stored.v = 4; } // round 13: auto-commit off (it raced the variant step)
  if (!stored.v || stored.v < 5) { if (!stored.silenceMs || stored.silenceMs === 2000) stored.silenceMs = 3000; stored.v = 5; }
  if (stored.v < 6) {
    if (isMobileUA()) {
      if (stored.micProfile === 'clean') stored.micProfile = 'auto';
      stored.hybrid = false;
    }
    stored.v = 6;
  }
  Object.assign(settings, stored);
} catch { /* ignore */ }
if (!isDeveloperMode) {
  Object.assign(settings, {
    captureAudio: false,
    hybrid: false,
    sttEngine: 'auto',
    micProfile: isMobileUA() ? 'auto' : 'clean',
    nearField: 'normal',
  });
}
watch(settings, (v) => { try { localStorage.setItem(SETTINGS_KEY, JSON.stringify(v)); } catch { /* ignore */ } }, { deep: true });

let ctx = null; let ctxAt = 0; let ctxPromise = null;
let nlu = null; let nluKey = ''; let dialog = null;
let session = null; let sessionEngine = '';
let startedAt = 0; let speechEndAt = 0; let listenStartupMs = null;
let pressAt = 0; let pressStartedSession = false; let holdActive = false; let keyStarted = false;
let countdownTimer = null; let undoTimer = null; let runToken = 0;
let lastExecutedKey = ''; let lastExecutedAt = 0; let duplicateAck = false;
let lastExecutedOrder = null; let listeningAfterExecution = null;
let shenavaSlowWarned = false;

const fa = (n) => faDigits(n);
const mb = (b) => (b / 1048576).toFixed(1);

const engineBadge = computed(() => settings.onlineFallback ? 'محلی + آنلاینِ پشتیبان' : 'روی دستگاه');
const engineHint = computed(() => settings.onlineFallback
  ? 'تشخیص محلی در اولویت است؛ در صورت خطای مدل، پشتیبان آنلاین مرورگر استفاده می‌شود و ممکن است صدا از دستگاه خارج شود.'
  : 'تشخیص گفتار روی دستگاه انجام می‌شود و صدا برای تشخیص ارسال نمی‌شود.');
const editableItems = computed(() => cmd.value?.items || []);
const needsTable = computed(() => plan.value?.needsTable);
const tableChoices = computed(() => {
  const list = (ctx?.tables || []).map((t) => ({ key: `t${t.id ?? t.number}`, label: t.label || t.name || `میز ${fa(t.number)}`, table: t }));
  // venues without seating control: tables of open orders
  (ctx?.orders || []).forEach((o) => {
    if (o.type === 'on-table' && o.table_number && !list.some((x) => Number(x.table.number) === Number(o.table_number))) {
      list.push({ key: `o${o.table_number}`, label: `میز ${fa(o.table_number)}`, table: { id: null, number: Number(o.table_number) } });
    }
  });
  const sug = plan.value?.suggestions || [];
  return list.sort((a, b) => (sug.includes(Number(b.table.number)) - sug.includes(Number(a.table.number)))).slice(0, 24);
});
const canConfirm = computed(() => !!plan.value?.run && !dialogAsk.value && !(cmd.value?.items || []).some((i) => i.complete === false) && !followUp.value);
const showCard = computed(() => !!plan.value && ['confirm', 'read', 'ask'].includes(state.value) || (!!plan.value && state.value === 'listening' && !!cmd.value));
const canFollowUp = computed(() => supportsVosk() && !!ctx?.speech?.model_url);
const money = (v) => `${fa(Math.round(Number(v) || 0).toLocaleString('en-US'))}`;
const orbState = computed(() => {
  if (state.value === 'listening' || followUp.value) return 'listening';
  if (speaking.value) return 'speaking';
  if (['loading', 'processing', 'executing'].includes(state.value)) return 'thinking';
  if (state.value === 'error') return 'error';
  return muted.value ? 'muted' : 'idle';
});
const STATE_LABELS = { listening: 'در حال شنیدن', speaking: 'در حال صحبت', thinking: 'در حال فکر', error: 'خطا', muted: 'میکروفون خاموش', idle: 'آماده' };
const stateLabel = computed(() => STATE_LABELS[orbState.value]);
const caption = computed(() => {
  if (state.value === 'loading') return progress.phase === 'download' ? `دریافت مدل گفتار… ${fa(Math.round((progress.ratio || 0) * 100))}٪` : 'آماده‌سازی…';
  if (orbState.value === 'listening') {
    if (partial.value) return partial.value;
    if (followUp.value) return followUp.value.prompt;
    if (dialogAsk.value) return dialogAsk.value.prompt;
    return level.value > 0.08 ? 'می‌شنوم…' : 'گوش می‌دهم — راحت صحبت کنید';
  }
  if (orbState.value === 'thinking') {
    if (state.value === 'executing') return 'در حال انجام…';
    if (state.value === 'processing' && cmd.value?.intent === 'add_items') return 'در حال بررسی گزینه‌ها…';
    return 'در حال فکر…';
  }
  if (orbState.value === 'speaking') return '';
  if (muted.value) return 'میکروفون خاموش است؛ برای صحبت روی گوی بزنید';
  return messages.value.length ? '' : 'برای صحبت روی گوی بزنید یا نگه دارید';
});
const captionKey = computed(() => (partial.value ? 'live' : caption.value));
function visibleGroups(it, idx) {
  return it.groups || []; // always open: staff can change any option / add-on at any time
}

/* ---------------------------------------------------------------- helpers */
function readTheme() {
  const root = document.documentElement.getAttribute('data-theme');
  const shell = document.querySelector('.garcon-root')?.getAttribute('data-theme') || document.querySelector('.app-shell')?.getAttribute('data-theme');
  const t = shell || root;
  theme.value = t === 'dark' || (!t && window.matchMedia?.('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
}
/* tiny UI sounds (WebAudio, no files); played only after the mic is open or closed so the VAD never calibrates on them */
let actx = null;
function blip(kind) {
  if (!settings.sounds || reducedMotion.value) return;
  try {
    actx = actx || new (window.AudioContext || window.webkitAudioContext)();
    const t = actx.currentTime + 0.01; const o = actx.createOscillator(); const g = actx.createGain();
    const f = { start: [620, 940], end: [880, 560], ok: [700, 1050], err: [320, 220] }[kind] || [600, 600];
    o.type = 'sine'; o.frequency.setValueAtTime(f[0], t); o.frequency.exponentialRampToValueAtTime(f[1], t + 0.12);
    g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.06, t + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, t + 0.2);
    o.connect(g).connect(actx.destination); o.start(t); o.stop(t + 0.22);
  } catch { /* ignore */ }
}
function finishUtterance() { haptic(10); stopListening(); }
function toggleMute() {
  muted.value = !muted.value;
  if (muted.value) {
    stopFollowUp();
    if (state.value === 'listening' || state.value === 'loading') { abortSession(); state.value = dialogAsk.value ? 'ask' : (plan.value?.run && cmd.value ? 'confirm' : 'idle'); }
  }
}
const newUtteranceId = () => `u${Date.now().toString(36)}${Math.random().toString(36).slice(2, 8)}`;
/** every recognised utterance → storage/logs/voice-*.log (all hypotheses, confidences, words, final intent); optional local WAV sample */
function logHeard(uid, res, sttMs, startupMs) {
  const c = cmd.value || {};
  const chosen = transcript.value || res.text || '';
  const alts = [{ text: res.text || '', source: res.engine === 'webspeech' ? 'webspeech' : 'grammar', confidence: res.confidence ?? null },
    ...(res.alternatives || []).map((a) => ({ text: a.text || '', source: a.source || 'free', confidence: a.confidence ?? null }))]
    .filter((a) => a.text || a.source !== 'free').slice(0, 8)
    .map((a) => ({ ...a, text: a.text.slice(0, 300), confidence: a.confidence == null ? null : Math.max(0, Math.min(1, Number(Number(a.confidence).toFixed(3)))), chosen: !!chosen && a.text === chosen }));
  const sample = !!(settings.captureAudio && res.audio?.length && ctx?.urls?.sample);
  logOutcome(ctx, {
    utterance_id: uid, outcome: 'heard', engine: (res.engine || sessionEngine || '').slice(0, 20),
    transcript: chosen.slice(0, 500), stt_confidence: res.confidence == null ? null : Math.max(0, Math.min(1, Number(res.confidence.toFixed(3)))),
    alternatives: alts,
    words: (res.words || []).slice(0, 60).map((w) => ({ w: String(w.word || '').slice(0, 60), c: Math.max(0, Math.min(1, Number((w.conf ?? 1).toFixed(3)))) })),
    intent: String(c.intent || (dialogAsk.value ? `answer:${dialogAsk.value.kind}` : (res.text ? 'unknown' : 'none'))).slice(0, 40),
    unknown_words: Math.max(0, Number(res.unk) || 0),
    slots: { table: c.table?.number ?? null, target: c.target?.id ?? null, items: (c.items || []).slice(0, 12).map((i) => ({ menu_id: i.menuId, qty: i.qty, variant: (i.variantLabel || '').slice(0, 120), extras: i.extraIds || [] })) },
    issues: (c.issues || []).slice(0, 20).map((x) => String(x).slice(0, 40)),
    latency_ms: Number.isFinite(sttMs) ? sttMs : null,
    startup_ms: Number.isFinite(startupMs) ? startupMs : null,
    audio: {
      noise_floor: res.noiseFloor == null ? null : Number(res.noiseFloor.toFixed(4)),
      peak: res.peak == null ? null : Number(res.peak.toFixed(4)),
      speech_frames: res.speechFrames ?? null,
      far_frames: res.farFrames ?? null,
      duration_ms: Number.isFinite(res.durationMs) ? Math.round(res.durationMs) : null,
      mic_profile: settings.micProfile, rate: res.sampleRate || null, heard_speech: res.heardSpeech ?? null,
    },
    sample: sample ? `${uid}.wav` : null,
  });
  if (sample) {
    const fd = new FormData();
    fd.append('audio', encodeWav(res.audio, res.sampleRate || 16000), `${uid}.wav`);
    fd.append('utterance_id', uid);
    fd.append('transcript', chosen.slice(0, 500));
    if (c.intent) fd.append('intent', String(c.intent).slice(0, 40));
    axios.post(ctx.urls.sample, fd, { timeout: 20000, headers: { Accept: 'application/json' } }).catch(() => {});
  }
  lastUtteranceId = uid;
}
function haptic(p) { try { navigator.vibrate?.(p); } catch { /* ignore */ } }
function say(text, force = false) { if ((settings.speak || force) && text) speak(text); }
function clearTimers() { clearInterval(countdownTimer); countdownTimer = null; countdown.value = 0; }

function setError(title, detail = '', retry = true, resubmit = false) {
  clearTimers(); stopFollowUp();
  Object.assign(error, { title, detail, retry, resubmit });
  state.value = 'error';
  haptic(60);
}

const MIC_ERRORS = {
  audio_suspended: ['صدای مرورگر فعال نشد', 'یک بار روی دایره بزنید و دوباره صحبت کنید.'],
  mic_denied: ['دسترسی به میکروفون داده نشده', 'از نوار آدرس مرورگر (یا تنظیمات برنامه) اجازه میکروفون را فعال کنید، یا دستور را تایپ کنید.'],
  mic_missing: ['میکروفونی پیدا نشد', 'یک میکروفون وصل کنید یا دستور را تایپ کنید.'],
  mic_busy: ['میکروفون در اختیار برنامه دیگری است', 'برنامه‌های تماس یا ضبط را ببندید و دوباره امتحان کنید.'],
  insecure: ['میکروفون فقط روی HTTPS کار می‌کند', 'پنل را با آدرس امن (https) باز کنید.'],
  mic_lost: ['اتصال میکروفون قطع شد', 'میکروفون جدا شد یا برنامه دیگری آن را گرفت؛ دوباره وصل کنید یا تایپ کنید.'],
  mic_error: ['میکروفون در دسترس نیست', 'دوباره امتحان کنید یا دستور را تایپ کنید.'],
  mic_unsupported: ['این مرورگر ضبط صدا را پشتیبانی نمی‌کند', 'از Chrome، Edge یا Firefox به‌روز استفاده کنید یا دستور را تایپ کنید.'],
  model_download: ['دریافت مدل گفتار ناموفق بود', 'اتصال اینترنت را بررسی کنید و دوباره امتحان کنید.'],
  model_load: ['آماده‌سازی مدل گفتار ناموفق بود', 'دوباره امتحان کنید؛ مدل از نو دریافت می‌شود.'],
  model_blocked: ['دریافت مدل گفتار مسدود شد', 'احتمالاً یک برنامه مدیریت دانلود (مثل IDM) فایل را گرفته است؛ آن را برای این سایت غیرفعال کنید و دوباره امتحان کنید.'],
  network: ['تشخیص آنلاین در دسترس نیست', 'اتصال را بررسی کنید یا پشتیبان آنلاین را خاموش کنید.'],
};

async function ensureContext(force = false, allowStale = false) {
  if (!force && ctx && Date.now() - ctxAt < CONTEXT_TTL) return ctx;
  if (!ctxPromise) {
    ctxPromise = fetchContext(props.contextUrl)
      .then((c) => { ctx = c; ctxAt = Date.now(); return c; })
      .finally(() => { ctxPromise = null; });
  }
  try { return await ctxPromise; }
  catch (e) {
    if (allowStale && ctx) return ctx;
    throw e;
  }
}

async function requestGisoo(transcriptText, sttConfidence, history = []) {
  const { data } = await axios.post(ctx.urls.ai_validate, {
    transcript: transcriptText,
    stt_confidence: sttConfidence,
    history: history.slice(-6),
  }, { timeout: 12000, headers: { Accept: 'application/json' } });

  const result = data?.result;
  if (data?.success !== true || typeof result?.is_command !== 'boolean'
    || !Number.isFinite(Number(result.confidence))) {
    throw new Error(data?.message || 'پاسخ اعتبارسنجی هوشمند معتبر نبود.');
  }
  return result;
}

function askAiClarification(question, transcriptText, sttConfidence, history = [], turns = 1, answer = null) {
  const prompt = String(question || '').trim() || 'منظورتان را کمی دقیق‌تر می‌گویید؟';
  if (answer) pushMsg('user', answer);
  else pushMsg('user', transcriptText);
  const nextHistory = [...history, { role: 'assistant', content: prompt }].slice(-6);
  aiClarification.value = { transcript: transcriptText, sttConfidence, history: nextHistory, turns };
  state.value = 'ask';
  pushMsg('bot', prompt);
  askTurn(prompt);
}

async function continueAiClarification(text, meta, n, orders) {
  const pending = aiClarification.value;
  const answer = String(text || '').trim();
  if (!pending || !answer) {
    state.value = 'ask';
    pushMsg('bot', 'جواب را متوجه نشدم؛ لطفاً پاسخ کوتاه‌تر یا دستور کامل را بگویید.', 'warn');
    if (settings.conversation && lastInputVoice && !muted.value && !document.hidden) startListening({ keepCard: true });
    return;
  }

  try {
    const result = await requestGisoo(pending.transcript, pending.sttConfidence, [
      ...pending.history,
      { role: 'user', content: answer },
    ]);
    const confidence = Number(result.confidence);
    const canonical = typeof result.normalized_command === 'string' ? result.normalized_command.trim() : '';
    if (result.is_command && !result.clarify && canonical && confidence >= 0.65) {
      const parsed = n.parse(canonical, {
        orders,
        currentOrderId: props.currentOrderId,
        sttConfidence: pending.sttConfidence,
      });
      if (parsed.intent !== 'unknown') {
        aiClarification.value = null;
        pushMsg('user', answer);
        await handleText(canonical, {
          ...meta,
          engine: 'ai',
          alternatives: [],
          aiResolved: true,
          originalTranscript: `${pending.transcript} — ${answer}`,
        });
        return;
      }
    }

    const question = typeof result.clarify === 'string' ? result.clarify.trim() : '';
    if (result.is_command && question && pending.turns < 3) {
      askAiClarification(question, pending.transcript, pending.sttConfidence, [
        ...pending.history,
        { role: 'user', content: answer },
      ], pending.turns + 1, answer);
      return;
    }

    aiClarification.value = null;
    state.value = 'idle';
    pushMsg('user', answer);
    pushMsg('bot', 'هنوز دستور کامل و قابل‌اجرا مشخص نشد؛ لطفاً همهٔ جزئیات را در یک جمله بگویید.', 'warn');
  } catch (error) {
    aiClarification.value = null;
    state.value = 'idle';
    pushMsg('user', answer);
    pushMsg('bot', `اعتبارسنجی AI انجام نشد (${error?.response?.data?.message || error?.message || 'خطای ارتباط'}). لطفاً دستور را کامل و واضح دوباره بگویید.`, 'warn');
  }
}

function ensureNlu(c) {
  const key = `${c.menu?.length}:${c.tables?.length}:${c.menu?.map((m) => m.id).join(',').length}`;
  if (!nlu || key !== nluKey) { nlu = createNlu({ menu: c.menu, tables: c.tables }); nluKey = key; dialog = null; }
  return nlu;
}
async function lookupCustomers(q) {
  const url = ctx?.urls?.customers;
  if (!url || !q) return [];
  try {
    const { data } = await axios.get(url, { params: { q }, timeout: 8000, headers: { Accept: 'application/json' } });
    return (data?.customers || data?.data || []).slice(0, 5).map((c) => ({ id: c.id, name: c.name || c.customer_name || '', phone: c.phone || c.phone_number || '', points: c.points ?? null }));
  } catch { return []; }
}
function ensureDialog(c) {
  ensureNlu(c);
  if (!dialog) dialog = createDialog({ nlu, getCtx: () => ctx, lookupCustomers, settings });
  return dialog;
}
function pushMsg(role, text, tone = '') {
  if (!text) return;
  messages.value = [...messages.value.slice(-40), { id: ++msgId, role, text, tone }];
  nextTick(() => { const el = chatScroll.value; if (el) el.scrollTop = el.scrollHeight; });
}
/** turn-taking: the assistant asked something → speak it, then listen again (conversation mode, voice input only) */
async function askTurn(text) {
  const token = runToken; const gen = gate.current; const askAt = dialogAsk.value;
  if (settings.speak && text) await speakAndWait(text).catch(() => {});
  if (token !== runToken || gate.isStale(gen) || dialogAsk.value !== askAt || !open.value || document.hidden) return;
  if (settings.conversation && lastInputVoice && !muted.value && state.value === 'ask') startListening({ keepCard: true });
}

/* ---------------------------------------------------------------- listening */
function prefersShenava(c) {
  return shouldUseShenava(settings.sttEngine) && supportsShenava() && !!c?.speech?.shenava_url;
}
async function startListening({ hold = false, keepCard = false, mode = 'command' } = {}) {
  if (state.value === 'ask' && isManualAsk(dialogAsk.value?.kind)) return; // name/phone: typed only, mic stays off
  if (busy.value || state.value === 'listening' || state.value === 'loading') return;
  listeningAfterExecution = state.value === 'done' && lastExecutedOrder?.expiresAt > Date.now() ? lastExecutedOrder : null;
  if (listeningAfterExecution) keepCard = true;
  const startupAt = performance.now();
  listenStartupMs = null;
  stopFollowUp();
  open.value = true; showSettings.value = false; editing.value = false;
  clearTimers(); stopUndo();
  partial.value = ''; warning.value = '';
  if (!keepCard && !dialog?.pending) { corrections = []; transcript.value = ''; plan.value = null; cmd.value = null; }
  pushToTalk.value = hold;
  listenMode = mode;
  const token = ++runToken;
  try {
    const c = await ensureContext(false, true).catch(() => null);
    const canShenava = prefersShenava(c) && supportsShenava() && !!c?.speech?.shenava_url;
    const canVosk = settings.sttEngine !== 'shenava' && supportsVosk() && !!c?.speech?.model_url;
    if (!canShenava && !canVosk && !(settings.onlineFallback && webSpeechAvailable)) {
      setError('تشخیص گفتار روی این مرورگر در دسترس نیست', 'دستور را تایپ کنید یا در تنظیمات، پشتیبان آنلاین را فعال کنید.', false);
      return;
    }
    let shenavaModel = null;
    if (canShenava) {
      if (!isShenavaInstalled(c.speech.shenava_url)) { state.value = 'loading'; Object.assign(progress, { phase: 'download', loaded: 0, total: 0, ratio: 0 }); } else { Object.assign(progress, { phase: 'prepare', ratio: null }); }
      const slowS = setTimeout(() => { if (token === runToken && state.value !== 'listening') state.value = 'loading'; }, 250);
      try {
        shenavaModel = await loadShenavaModel(c.speech.shenava_url, { onProgress: (p) => { if (token === runToken) Object.assign(progress, p); } });
        if (shenavaModel.backend === 'wasm' && !shenavaSlowWarned) {
          shenavaSlowWarned = true;
          pushMsg('bot', 'شنوا روی این دستگاه با WASM اجرا می‌شود (کندتر از WebGPU)؛ Chrome به‌روز با شتاب‌دهی سخت‌افزاری سریع‌تر است.', 'warn');
        }
      } catch (e) {
        clearTimeout(slowS);
        if (canVosk) pushMsg('bot', `شنوا بارگذاری نشد (${e?.code || e?.message || 'خطا'})؛ برای همین بار از vosk استفاده می‌شود.`, 'warn');
        else if (!(settings.onlineFallback && webSpeechAvailable)) throw Object.assign(e, { code: e.code || 'model_download' });
      }
      clearTimeout(slowS);
    }
    let model = null;
    if (!shenavaModel && canVosk) {
      if (!isModelInstalled(c.speech.model_url)) { state.value = 'loading'; Object.assign(progress, { phase: 'download', loaded: 0, total: 0, ratio: 0 }); } else { Object.assign(progress, { phase: 'prepare', ratio: null }); }
      const slow = setTimeout(() => { if (token === runToken && state.value !== 'listening') state.value = 'loading'; }, 250);
      try {
        model = await loadVoskModel(c.speech.model_url, { onProgress: (p) => { if (token === runToken) Object.assign(progress, p); } });
      } catch (e) {
        clearTimeout(slow);
        if (!(settings.onlineFallback && webSpeechAvailable)) throw Object.assign(e, { code: e.code || 'model_download' });
        model = null;
      }
      clearTimeout(slow);
    }
    if (token !== runToken) return;
    if (hold && !holdActive && !keyStarted) pushToTalk.value = false; // released while the model was loading → toggle mode
    const common = {
      onPartial: (t) => { partial.value = t; },
      onAutoStop: () => { if (token === runToken && !pushToTalk.value) stopListening(); },
    };
    const onLost = () => { if (token === runToken && state.value === 'listening') { abortSession(); const m = MIC_ERRORS.mic_lost; setError(m[0], m[1], true); } };
    if (shenavaModel) {
      const confirmMode = mode === 'confirm';
      // Shenava transcribes freely (no grammar); confirm mode only shortens the end-of-speech window
      session = await startShenavaSession({
        model: shenavaModel, onLevel: (v) => { level.value = v; }, micProfile: settings.micProfile, nearField: settings.nearField, keepAudio: !!settings.captureAudio,
        silenceMs: pushToTalk.value ? 6000 : (confirmMode ? 900 : Number(settings.silenceMs) || 3000),
        endpointMs: confirmMode ? 300 : (pushToTalk.value ? 6000 : Number(settings.silenceMs) || 3000), autoStop: !pushToTalk.value,
        maxMs: confirmMode ? 8000 : 20000, ...common,
        onDeviceLost: onLost,
      });
      sessionEngine = 'shenava';
    } else if (model) {
      const confirmMode = mode === 'confirm';
      // confirm mode: tiny yes/no grammar → Kaldi closes the phrase almost immediately and we stop ~300 ms later
      const words = confirmMode ? CONFIRM_WORDS : ensureNlu(c).grammarWords();
      session = await startVoskSession({
        model, grammar: words, onLevel: (v) => { level.value = v; }, micProfile: settings.micProfile, nearField: settings.nearField, keepAudio: !!settings.captureAudio,
        silenceMs: pushToTalk.value ? 6000 : (confirmMode ? 800 : Number(settings.silenceMs) || 3000),
        endpointMs: confirmMode ? 300 : (pushToTalk.value ? 6000 : Number(settings.silenceMs) || 3000),
        freePass: !isMobileUA() && !confirmMode && (settings.hybrid || ['customer', 'open_account', 'text'].includes(dialogAsk.value?.kind)), maxMs: confirmMode ? 6000 : 20000, ...common,
        onDeviceLost: onLost,
      });
      sessionEngine = 'vosk';
    } else {
      session = startWebSpeechSession(common);
      sessionEngine = 'webspeech';
    }
    if (token !== runToken) { session.abort(); session = null; return; }
    startedAt = performance.now();
    listenStartupMs = Math.round(startedAt - startupAt);
    state.value = 'listening';
    haptic(12);
  } catch (e) {
    session = null;
    const m = MIC_ERRORS[e?.code];
    if (m) setError(m[0], m[1], e.code !== 'insecure' && e.code !== 'mic_unsupported');
    else setError('شروع گوش دادن ممکن نشد', e?.message || '', true);
  }
}

async function stopListening() {
  const s = session; session = null;
  if (!s || state.value !== 'listening') return;
  state.value = 'processing';
  level.value = 0;
  speechEndAt = performance.now();
  const gen = gate.current;
  const startupMs = listenStartupMs;
  try {
    const res = await s.stop();
    if (gate.isStale(gen)) { logHeard(newUtteranceId(), { ...res, stale: true }, 0, startupMs); return; } // user moved on (tap / typed / new step): ignore
    const sttMs = Math.round(performance.now() - speechEndAt);
    const uid = newUtteranceId();
    const afterExecution = listeningAfterExecution;
    const mode = listenMode; listenMode = 'command';
    if (mode === 'confirm') { logHeard(uid, res, sttMs, startupMs); await handleConfirmReply(res); return; }
    // require confidence: a low-confidence guess is not acted on — ask to repeat (once), keeping the card/question
    const nWords = (res.words || []).length;
    const unknownWords = Math.max(0, Number(res.unk) || 0);
    const sttConfidence = confidenceAfterUnknowns(res.confidence ?? 1, nWords, unknownWords);
    const commandRate = commandGuard(res.text || '', { orders: ctx?.orders || [], currentOrderId: props.currentOrderId, sttConfidence, menu: ctx?.menu || [], tables: ctx?.tables || [] });
    const lowConf = res.engine !== 'webspeech' && res.text && (!isReliableTranscription(sttConfidence, unknownWords, dialogAsk.value ? 0.45 : 0.55) || (nWords === 1 && sttConfidence < 0.7 && !dialogAsk.value));
    const likelyCasual = res.text && !commandRate.isCommand && commandRate.confidence < 0.55;
    const aiCanClarify = !!(res.text && ctx?.ai?.gisoo && !dialogAsk.value && !aiClarification.value && !plan.value?.run && !afterExecution);
    if ((lowConf || likelyCasual) && !aiCanClarify && !aiClarification.value) {
      logHeard(uid, { ...res, text: res.text }, sttMs, startupMs);
      const q = likelyCasual ? 'این جمله به‌نظر یک دستور مشخص نبود؛ دوباره واضح‌تر بگویید.' : 'مطمئن نشدم چی گفتید؛ دوباره بگویید.';
      pushMsg('bot', `${q} (شنیدم «${res.text}»)`, 'warn');
      state.value = afterExecution ? 'done' : (dialogAsk.value ? 'ask' : (plan.value?.run && cmd.value ? 'confirm' : 'idle'));
      if (settings.speak) await speakAndWait(q).catch(() => {});
      if (repeatAsked < 1 && open.value && !muted.value && !document.hidden) {
        repeatAsked++;
        startListening({ keepCard: true });
      } else {
        repeatAsked = 0;
      }
      return;
    }
    repeatAsked = 0;
    if (!res.text) {
      logHeard(uid, res, sttMs, startupMs);
      if (aiClarification.value) {
        state.value = 'ask';
        pushMsg('bot', 'جواب را نشنیدم؛ لطفاً دوباره بگویید.', 'warn');
        if (open.value && !muted.value && !document.hidden) startListening({ keepCard: true });
        return;
      }
      if (afterExecution) {
        listeningAfterExecution = null;
        state.value = 'done';
        pushMsg('bot', 'سفارش ثبت شده است؛ اگر می‌خواهید جایش را عوض کنید، مقصد را واضح بگویید.', 'warn');
        return;
      }
      if (plan.value?.run && cmd.value && !dialogAsk.value) { state.value = 'confirm'; return; } // silence after «تایید می‌کنید؟» → buttons
      if (dialogAsk.value) { state.value = 'ask'; warning.value = 'چیزی نشنیدم؛ دوباره بگویید یا گزینه را لمس کنید.'; return; }
      const detail = res.heardSpeech === false
        ? `ضبط فعال بود اما گفتار از صدای زمینه جدا نشد (قلهٔ صدا ${fa(res.peak ?? 0)}، ${fa(res.farFrames ?? 0)} فریم دور). گوشی را نزدیک‌تر کنید و دوباره بگویید.`
        : `موتور ${res.engine || sessionEngine || 'محلی'} صدا را دریافت کرد اما متنی استخراج نکرد. دوباره امتحان کنید؛ اگر تکرار شد از Chrome به‌روز و حالت میکروفون «خودکار» استفاده کنید.`;
      setError(res.heardSpeech === false ? 'گفتار از صدای گوشی تشخیص داده نشد' : 'صدا دریافت شد، اما متن ساخته نشد', detail, true);
      return;
    }
    const pre = correctionPrefix; correctionPrefix = '';
    const withPre = (x) => (pre ? `${pre} ${x}` : x);
    listeningAfterExecution = null;
    await handleText(withPre(res.text), {
      engine: res.engine || sessionEngine,
      sttConfidence,
      sttMs,
      alternatives: (res.alternatives || []).map((x) => ({ ...x, text: withPre(x.text) })),
      afterExecutedOrder: afterExecution,
      aiReviewNeeded: aiCanClarify && (lowConf || likelyCasual),
    });
    logHeard(uid, res, sttMs, startupMs);
  } catch (e) {
    const m = MIC_ERRORS[e?.code];
    setError(m?.[0] || 'خطا در تشخیص گفتار', m?.[1] || e?.message || '', true);
  }
}

function toggleListening() {
  if (state.value === 'listening') stopListening();
  else startListening();
}

function abortSession() {
  runToken++;
  const s = session; session = null;
  try { s?.abort(); } catch { /* ignore */ }
  level.value = 0;
}

/* pointer: tap = toggle, hold = push-to-talk */
function onOrbDown(e) {
  if (e.button !== undefined && e.button !== 0) return;
  pressAt = Date.now(); holdActive = true; muted.value = false;
  primeAudio(); // unlock audio inside the tap (Android/iOS)
  // the floating orb disappears when the full-screen chat opens, so the release is caught on window
  window.addEventListener('pointerup', onOrbUp, { once: true });
  window.addEventListener('pointercancel', onOrbUp, { once: true });
  pressStartedSession = state.value !== 'listening';
  if (pressStartedSession) startListening({ hold: true });
}
function onOrbUp() {
  if (!holdActive) return;
  holdActive = false;
  const held = Date.now() - pressAt;
  if (!pressStartedSession) { stopListening(); return; } // second tap ends a toggle session
  if (held >= HOLD_MS) {
    if (state.value === 'listening') stopListening();
  } else {
    pushToTalk.value = false; // tap → toggle mode, VAD ends it
  }
}

/* hotkey Alt+V: tap toggles, hold = push-to-talk */
let keyDownAt = 0;
function isHotkey(e) { return e.altKey && !e.ctrlKey && !e.metaKey && (e.code === 'KeyV' || e.key === 'v' || e.key === 'V' || e.key === 'ر'); }
function onKeyDown(e) {
  if (isHotkey(e)) {
    e.preventDefault();
    if (e.repeat) return;
    keyDownAt = Date.now();
    keyStarted = state.value !== 'listening';
    if (keyStarted) { primeAudio(); startListening({ hold: true }); } else stopListening();
    return;
  }
  if (!open.value) return;
  if (e.key === 'Escape') { onEscape(); return; }
  if (e.key === 'Enter' && state.value === 'confirm' && document.activeElement !== typeInput.value) { e.preventDefault(); confirm(); }
  if (state.value === 'ask' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) && /^[1-9]$/.test(e.key) && choiceCards.value[Number(e.key) - 1]) { pickCard(choiceCards.value[Number(e.key) - 1]); return; }
  if (state.value === 'confirm' && document.activeElement !== typeInput.value && /^[1-9]$/.test(e.key) && dialogAsk.value?.chips?.[Number(e.key) - 1]) answerChip(dialogAsk.value.chips[Number(e.key) - 1]);
}
function onKeyUp(e) {
  if (!keyStarted || !(e.code === 'KeyV' || e.key === 'Alt' || e.key === 'v' || e.key === 'V' || e.key === 'ر')) return;
  keyStarted = false;
  if (Date.now() - keyDownAt >= HOLD_MS) { if (state.value === 'listening') stopListening(); } else pushToTalk.value = false;
}

/* ---------------------------------------------------------------- understanding */
async function runText(text, extra = {}) {
  gate.bump();
  open.value = true;
  abortSession(); clearTimers(); stopUndo();
  state.value = 'processing';
  await handleText(text, { engine: 'text', sttConfidence: 1, sttMs: 0, ...extra });
}
function answerChip(chip) {
  if (busy.value) return;
  runText(typeof chip.value === 'object' ? chip.label : '', { choice: chip.value, label: chip.label });
}

function submitTyped() {
  const t = typed.value.trim();
  if (!t || busy.value) return;
  const afterExecutedOrder = state.value === 'done' && lastExecutedOrder?.expiresAt > Date.now() ? lastExecutedOrder : null;
  if (editing.value && transcript.value && t !== transcript.value) corrections.push({ from: transcript.value, to: t, how: 'typed' });
  typed.value = ''; editing.value = false; lastUtteranceId = null;
  runText(t, { afterExecutedOrder });
}

async function handleExecutedOrderCorrection(text, recent, c, n, dm, meta, t0) {
  const norm = normalizeFa(text);
  const parsed = n.parse(text, { orders: c.orders || [] });
  const correction = /(^| )(نه|نخیر|اشتباه|اصلاح|برای|واسه|ببر|انتقال|جابه)( |$)/.test(norm);
  if (!correction || parsed.items?.length) return false;

  pushMsg('user', text);
  const order = (c.orders || []).find((o) => Number(o.id) === Number(recent.id));
  if (!order) {
    state.value = 'done';
    pushMsg('bot', 'سفارش تازه‌ثبت‌شده را در اطلاعات فعلی پیدا نکردم؛ شماره سفارش یا میز را مشخص کنید.', 'warn');
    return true;
  }
  if (order.type !== 'on-table') {
    state.value = 'done';
    pushMsg('bot', 'این سفارش میز ندارد؛ برای تغییر نوع سفارش باید از پنل سفارش استفاده کنید.', 'warn');
    return true;
  }

  const moveCmd = {
    intent: 'move_table', mutating: true, requiresExplicitConfirmation: true, target: order,
    table: { number: Number(order.table_number) || null, label: order.table_label || `میز ${fa(order.table_number)}` },
    slots: {}, issues: [],
  };
  if (parsed.table && !parsed.table.invalid && Number(parsed.table.number) !== Number(order.table_number)) {
    moveCmd.slots.toTable = parsed.table;
  } else if (parsed.table && Number(parsed.table.number) === Number(order.table_number)) {
    warning.value = 'این سفارش همین حالا روی همین میز است؛ مقصد دیگری را بگویید.';
  }
  cmd.value = moveCmd;
  dm.setCommand(moveCmd);
  const result = dm.resume(moveCmd);
  if (parsed.table?.invalid) pushMsg('bot', `میز ${fa(parsed.table.number)} در این شعبه معتبر نیست؛ میز مقصد را از گزینه‌ها انتخاب کنید.`, 'warn');
  applyDialog(result, meta, t0);
  return true;
}

async function handleText(text, meta) {
  lastInputVoice = meta.engine !== 'text';
  duplicateAck = false; // a new command clears the duplicate guard
  const t0 = performance.now();
  let c;
  const continuingOrderVoice = !meta.afterExecutedOrder && ['confirm', 'processing'].includes(state.value)
    && cmd.value?.intent === 'add_items' && meta.engine !== 'text' && ctx;
  try { c = continuingOrderVoice ? ctx : await ensureContext(!!meta.afterExecutedOrder, !!ctx); }
  catch { setError('دریافت اطلاعات سفارش‌ها ممکن نشد', 'اتصال را بررسی کنید.', true); return; }
  const n = ensureNlu(c);
  const dm = ensureDialog(c);
  if (aiClarification.value && !meta.aiResolved) {
    transcript.value = text;
    await continueAiClarification(text, meta, n, c.orders || []);
    return;
  }
  if (meta.afterExecutedOrder) {
    if (await handleExecutedOrderCorrection(text, meta.afterExecutedOrder, c, n, dm, meta, t0)) return;
    if (isStandaloneConfirmation(text)) {
      state.value = 'done';
      pushMsg('bot', 'این سفارش قبلاً ثبت شده است. برای تغییر میز بگویید «نه، برای میز پنج بود».', 'warn');
      return;
    }
    dm.reset(); dialogAsk.value = null; cmd.value = null; plan.value = null;
    state.value = 'processing';
  }
  // Only a standalone affirmative is a confirmation; affirmatives embedded in a correction are not.
  if (!dm.pending && !dialogAsk.value && !followUp.value && state.value !== 'ask' && meta.choice === undefined && plan.value?.run && cmd.value && isStandaloneConfirmation(text)) {
    pushMsg('user', text); state.value = 'confirm'; await confirm(); return;
  }
  if (!dm.pending && !dialogAsk.value && !followUp.value && ['confirm', 'processing'].includes(state.value) && cmd.value?.intent === 'add_items') {
    if (CONFIRM_CANCEL_RE.test(normalizeFa(text))) { state.value = 'confirm'; pushMsg('bot', 'لغو شد.'); cancel(); return; }
    const edit = applyActiveDraftCorrection(cmd.value, text, n, c);
    if (edit.changed) {
      pushMsg('user', text);
      corrections.push({ from: transcript.value || '', to: text, how: 'active_draft' });
      cmd.value.requiresExplicitConfirmation = true;
      dialog?.setCommand(cmd.value);
      rebuildPlan();
      clearTimers();
      pushMsg('bot', 'اصلاحات روی سفارش اعمال شد؛ کارت را بررسی و تأیید کنید.');
      if (settings.conversation && lastInputVoice && !muted.value && !document.hidden) startListening({ keepCard: true, mode: 'command' });
      return;
    }
    const norm = normalizeFa(text);
    state.value = 'confirm';
    warning.value = edit.invalidTable
      ? `میز ${fa(edit.invalidTable.number)} در این شعبه پیدا نشد؛ میز معتبر را انتخاب یا دوباره بگویید.`
      : edit.ambiguous
      ? 'مشخص کنید تغییر برای کدام آیتم است؛ نام آیتم را هم بگویید.'
      : /^(نه|نخیر|خیر)$/.test(norm)
        ? 'کدام مورد را عوض کنم؟ مثلاً «برای میز پنج»، «سایز بزرگ» یا «دو تا».'
        : 'این اصلاح را مطمئن نفهمیدم؛ کارت تغییر نکرده است. میز، تعداد یا گزینه را واضح‌تر بگویید.';
    pushMsg('bot', warning.value, 'warn');
    if (settings.conversation && lastInputVoice && !muted.value && !document.hidden) startListening({ keepCard: true, mode: 'command' });
    return;
  }
  if (dm.pending || meta.choice !== undefined) {
    // answer to the assistant's question (voice, typed or a tapped chip)
    pushMsg('user', meta.label || text);
    const r = await dm.handle(text, { meta: { currentOrderId: props.currentOrderId }, choice: meta.choice });
    applyDialog(r, meta, t0);
    return;
  }
  transcript.value = text;
  const pctx = { currentOrderId: props.currentOrderId, orders: c.orders, sttConfidence: meta.engine === 'text' ? 1 : (meta.sttConfidence || 1) };
  const hyps = [{ text, source: 'grammar', prior: 1 }, ...(meta.alternatives || []).map((a) => ({ ...a, prior: 0.85 }))];
  const best = hyps.length > 1 ? n.chooseHypothesis(hyps, pctx) : null;
  if (best && best.text !== text) transcript.value = best.text;
  const parsed = best ? best.parsed : n.parse(text, { currentOrderId: props.currentOrderId, orders: c.orders, sttConfidence: meta.engine === 'text' ? 1 : (meta.sttConfidence || 1) });
  if (c.ai?.gisoo && !meta.aiResolved && !dialogAsk.value && !followUp.value && !meta.afterExecutedOrder
    && (meta.aiReviewNeeded || parsed.intent === 'unknown')) {
    let review;
    try {
      review = await requestGisoo(text, meta.sttConfidence ?? 1);
    } catch (error) {
      pushMsg('user', text);
      pushMsg('bot', `نتوانستم از AI برای روشن‌کردن دستور کمک بگیرم (${error?.response?.data?.message || error?.message || 'خطای ارتباط'}). لطفاً دستور کامل را دوباره بگویید.`, 'warn');
      state.value = 'idle';
      return;
    }

    const confidence = Number(review.confidence);
    const question = typeof review.clarify === 'string' ? review.clarify.trim() : '';
    const normalizedCommand = typeof review.normalized_command === 'string' ? review.normalized_command.trim() : '';
    if (review.is_command && question) {
      askAiClarification(question, text, meta.sttConfidence ?? 1);
      return;
    }
    if (review.is_command && normalizedCommand && confidence >= 0.65) {
      const aiParsed = n.parse(normalizedCommand, {
        currentOrderId: props.currentOrderId,
        orders: c.orders,
        sttConfidence: meta.sttConfidence ?? 1,
      });
      if (aiParsed.intent !== 'unknown') {
        await handleText(normalizedCommand, {
          ...meta,
          engine: 'ai',
          alternatives: [],
          aiResolved: true,
          originalTranscript: text,
        });
        return;
      }
    }
    if (!review.is_command && confidence >= 0.65) {
      pushMsg('user', text);
      pushMsg('bot', 'این گفتار را به‌عنوان دستور کاری تشخیص ندادم. اگر منظورتان مدیریت سفارش است، دستور را واضح‌تر بگویید.', 'warn');
      state.value = 'idle';
      return;
    }

    askAiClarification(
      question || 'برای اینکه درست انجامش بدهم، لطفاً میز، سفارش یا آیتم موردنظر را واضح‌تر بگویید.',
      text,
      meta.sttConfidence ?? 1,
    );
    return;
  }
  parsed.heardAlternatives = hyps.map((h) => h.text);
  parsed.engine = meta.engine;
  parsed.sttConfidence = meta.sttConfidence;
  if (meta.aiResolved) parsed.requiresExplicitConfirmation = true;
  if (settings.askPriced) {
    // stricter mode: a priced group the waiter did not say is not silently defaulted
    parsed.items.forEach((it) => {
      const unsaid = (it.groups || []).filter((g) => !g.said && g.options.some((o) => o.delta)).map((g) => g.id);
      if (unsaid.length) n.configure(it, { ambiguous: [...(it.ambiguousGroups || []), ...unsaid] });
    });
    if (parsed.items.some((i) => !i.complete) && !parsed.issues.includes('needs_choice')) parsed.issues.push('needs_choice');
  }
  parsed.timing = { stt_ms: meta.sttMs, nlu_ms: Math.round(performance.now() - t0) };
  pushMsg('user', meta.originalTranscript || transcript.value);
  if (meta.aiResolved) {
    parsed.requiresExplicitConfirmation = true;
    pushMsg('bot', `برداشت برای بررسی: «${transcript.value}» — اجرای دستور فقط بعد از تأیید دستی شماست.`, 'warn');
  }
  const r = await dm.handle(transcript.value, { meta: { currentOrderId: props.currentOrderId, sttConfidence: parsed.sttConfidence }, parsed });
  applyDialog(r, meta, t0);
}

function applyDialog(r, meta, t0) {
  gate.bump(); clearTimers(); stopFollowUp();
  dialogAsk.value = null;
  if (r.cancelled) { pushMsg('bot', r.reply); say(r.reply); softReset(); return; }
  if (r.soft) {
    if (plan.value?.readOnly && cmd.value?.intent === 'status') {
      state.value = 'read';
      if (settings.conversation && lastInputVoice && !muted.value && !document.hidden) {
        startListening({ keepCard: true, mode: 'command' });
      }
      return;
    }
    // a stray «تایید»/«آره» with nothing pending: answer in words, keep the current card
    pushMsg('bot', r.reply, 'warn'); say(r.reply);
    state.value = plan.value?.run && cmd.value ? 'confirm' : 'idle';
    return;
  }
  if (r.note) pushMsg('bot', r.note, 'warn');
  if (r.cmd) {
    r.cmd.engine = r.cmd.engine || meta.engine;
    r.cmd.timing = r.cmd.timing || { stt_ms: meta.sttMs || 0, nlu_ms: Math.round(performance.now() - t0) };
    cmd.value = r.cmd;
  }
  if (r.unknown) { rebuildPlan(); return; }
  if (r.ask && r.ask.kind !== 'choice') {
    // ask in the chat; the card (if any) stays visible underneath
    dialogAsk.value = r.ask;
    try { plan.value = buildPlan(r.cmd, ctx); } catch { plan.value = null; }
    state.value = 'ask';
    pushMsg('bot', r.reply || r.ask.prompt, r.retry ? 'warn' : '');
    haptic(8);
    askTurn(r.reply || r.ask.prompt);
    return;
  }
  rebuildPlan();
  if (r.ready && plan.value && !plan.value.readOnly && state.value === 'confirm') {
    const q = r.corrected ? 'اصلاح شد. تایید می‌کنید؟' : 'تایید می‌کنید؟';
    pushMsg('bot', q);
    if (settings.conversation && lastInputVoice && !followUp.value) listenForConfirm(q);
  }
}

function rebuildPlan() {
  clearTimers();
  const c = cmd.value;
  warning.value = '';
  try {
    const p = buildPlan(c, ctx);
    plan.value = p;
    const ambiguous = c.items?.some((i) => i.ambiguous);
    const weakItem = c.items?.some((i) => i.score < 0.75 || (i.score < 0.9 && i.candidates?.length > 1)); // unique partial names («رگولار») are fine
    const lowConf = (c.confidence ?? 1) < 0.6 || weakItem || (c.engine !== 'text' && (c.sttConfidence ?? 1) < 0.7);
    const missing = firstMissing(c);
    const unusual = c.items?.find((i) => i.qty > 20);
    if (missing) warning.value = `برای «${missing.item.name}» ${missing.group.title} را انتخاب کنید.`;
    else if (c.table?.snapped) warning.value = `«میز ${fa(c.table.heardNumber)}» در این شعبه نیست؛ ${c.table.label} منظورتان است؟`;
    else if (c.table?.misheard || c.table?.weakTableWord || c.table?.implicit) warning.value = `${fa(c.table.label)} را درست شنیدم؟ بررسی کنید.`;
    else if (c.items?.some((i) => i.qtyUncertain)) warning.value = 'تعداد را بررسی کنید؛ ممکن است با شماره میز قاطی شده باشد.';
    else if (unusual) warning.value = `تعداد ${fa(unusual.qty)} برای «${unusual.name}» غیرعادی است؛ بررسی کنید.`;
    else if (c.issues?.includes('close_alternative')) warning.value = 'دو برداشت نزدیک شنیدم؛ اگر اشتباه است گزینه پایین را بزنید.';
    else if (c.unknown?.length && !['note', 'set_customer', 'pay'].includes(c.intent)) warning.value = `این بخش را متوجه نشدم: «${c.unknown.join('، ')}»`;
    else if (lowConf) warning.value = 'مطمئن نیستم درست شنیده باشم؛ لطفاً بررسی کنید.';
    else if (ambiguous) warning.value = 'یکی از آیتم‌ها چند معنی دارد؛ گزینه درست را انتخاب کنید.';
    if (p.readOnly) {
      state.value = 'read';
      pushMsg('bot', p.speak);
      logOutcome(ctx, auditPayload('read'));
      if (settings.conversation && lastInputVoice && !muted.value && !document.hidden) {
        const token = runToken; const gen = gate.current;
        void (async () => {
          if (settings.speak && p.speak) await speakAndWait(p.speak).catch(() => {});
          if (token === runToken && gate.isStale(gen) === false && state.value === 'read'
            && open.value && !muted.value && !document.hidden) {
            startListening({ keepCard: true, mode: 'command' });
          }
        })();
      } else say(p.speak);
      return;
    }
    state.value = 'confirm';
    haptic(8);
    nextTick(() => confirmBtn.value?.focus?.({ preventScroll: true }));
    if (missing) { maybeFollowUp(missing); return; }
    if (dialog && c.intent === 'add_items') {
      const r = dialog.resume(c);
      if (r.ask && r.ask.kind !== 'choice') { dialogAsk.value = r.ask; state.value = 'ask'; pushMsg('bot', r.ask.prompt); askTurn(r.ask.prompt); return; }
    }
    const conf = assessConfidence(c, p, { noisy: !!c.noisy });
    confLevel.value = conf.level;
    if (conf.level === 'low' && !warning.value) { const h = lowHint(conf.reasons); if (h) warning.value = h; }
    if (!c.requiresExplicitConfirmation && !warning.value && canConfirm.value && conf.level !== 'explicit' && conf.level !== 'low'
      && ((settings.autoCommit && conf.level === 'high') || settings.autoConfirm)) startCountdown(settings.autoCommit && conf.level === 'high' ? settings.autoCommitSeconds : settings.autoConfirmSeconds);
  } catch (e) {
    plan.value = null;
    if (e instanceof PlanError) {
      if ((e.code === 'no_target' && c.intent === 'add_items' && c.items?.length) || e.code === 'bad_table') {
        // keep the card; ask for a table with chips (never guess an unknown table)
        plan.value = {
          kind: 'create', verb: c.intent === 'add_items' ? 'سفارش' : 'انتخاب میز', title: 'میز را انتخاب کنید',
          lines: (c.items || []).map((i) => `${fa(i.qty)} × ${i.name}`), needsTable: true,
          badTable: e.code === 'bad_table' ? c.table?.heardNumber ?? c.table?.number : null, suggestions: c.table?.suggestions || [],
        };
        state.value = 'confirm';
        say(e.code === 'bad_table' ? 'کدوم میز؟' : '');
        return;
      }
      setError(e.message, e.code === 'unknown' ? 'می‌توانید دستور را تایپ یا اصلاح کنید.' : '', e.code === 'unknown');
      logOutcome(ctx, auditPayload('failed', e.code));
    } else {
      setError('خطای غیرمنتظره', e?.message || '', true);
    }
  }
}

/** tap on the compact card commits now (buttons / chips inside keep their own action) */
function onCardTap(e) {
  if (countdown.value <= 0 || e.target.closest('button, input, select, a, label')) return;
  clearTimers(); confirm();
}
function startCountdown(sec) {
  const total = Math.max(1, Number(sec ?? settings.autoConfirmSeconds) || 3);
  let left = total * 10;
  const startGen = gate.current;
  countdown.value = total; countdownRatio.value = 1;
  countdownTimer = setInterval(() => {
    left--;
    countdown.value = Math.ceil(left / 10); countdownRatio.value = left / (total * 10);
    if (left <= 0) { clearTimers(); if (gate.isStale(startGen)) return; confirm(); }
  }, 100);
}

/* ---------------------------------------------------------------- card edits */
function touch() {
  const resumeVoice = (state.value === 'listening' || !!session)
    && settings.conversation && lastInputVoice && !muted.value && !document.hidden;
  gate.bump();
  if (state.value === 'listening' || session) abortSession();
  clearTimers();
  stopFollowUp();
  cmd.value = { ...cmd.value, items: [...cmd.value.items] };
  dialog?.setCommand(cmd.value);
  warning.value = '';
  rebuildPlan();
  if (resumeVoice && cmd.value?.intent === 'add_items' && state.value === 'confirm' && !followUp.value && !dialogAsk.value) {
    startListening({ keepCard: true, mode: 'command' });
  }
}
function bumpQty(i, d) { const it = cmd.value.items[i]; cmd.value.items[i] = { ...it, qty: Math.min(99, Math.max(1, it.qty + d)) }; touch(); }
function dropItem(i) { cmd.value.items.splice(i, 1); if (!cmd.value.items.length) { cancel(); return; } touch(); }
function chooseCandidate(i, c) {
  const fresh = nlu.itemFor(c.menuId, cmd.value.items[i].qty);
  cmd.value.items[i] = { ...fresh, ambiguous: false, candidates: cmd.value.items[i].candidates, heard: cmd.value.items[i].heard };
  touch();
}
function pickOption(i, groupId, optIdx) {
  stopFollowUp();
  const it = cmd.value.items[i];
  nlu.configure(it, { picks: { ...it.picks, [groupId]: optIdx } });
  cmd.value.items[i] = it;
  touch();
}
function toggleExtra(i, extraId) {
  const it = cmd.value.items[i];
  const has = it.extraIds.includes(extraId);
  const sec = (it.extrasView || []).find((s) => s.items.some((e) => e.id === extraId));
  let next = has ? it.extraIds.filter((x) => x !== extraId) : [...it.extraIds, extraId];
  // max rule (when the API provides one): drop the oldest pick of that group
  if (!has && sec?.max) {
    const inSec = next.filter((x) => sec.items.some((e) => e.id === x));
    if (inSec.length > sec.max) next = next.filter((x) => x !== inSec[0]);
  }
  nlu.configure(it, { extras: next });
  cmd.value.items[i] = it;
  touch();
}
function firstMissing(c) {
  for (let idx = 0; idx < (c?.items || []).length; idx++) {
    const item = c.items[idx];
    const group = (item.groups || []).find((g) => g.missing);
    if (group) return { idx, item, group };
  }
  return null;
}

/* voice follow-up: «کدوم سایز؟» → «بزرگ» */
let followSession = null;
function stopFollowUp() {
  const s = followSession; followSession = null;
  try { s?.abort(); } catch { /* ignore */ }
  if (followUp.value) { followUp.value = null; partial.value = ''; level.value = 0; }
}
function maybeFollowUp(m) {
  if (!settings.voiceFollowUp || !canFollowUp.value || cmd.value?.engine === 'text' || document.hidden) return;
  askByVoice(m.idx, m.group.id, true);
}
async function askByVoice(idx, groupId, auto = false) {
  if (followUp.value && followUp.value.idx === idx && followUp.value.groupId === groupId) { stopFollowUp(); return; }
  if (state.value === 'listening') abortSession();
  state.value = 'confirm';
  stopFollowUp(); clearTimers();
  const item = cmd.value?.items?.[idx]; const g = item?.groups?.find((x) => x.id === groupId);
  if (!item || !g) return;
  if (auto && muted.value) return;
  const tries = auto ? (item._tries = (item._tries || 0) + 1) : 1;
  if (auto && tries > 2) return; // asked twice: chips only, never loop
  const token = runToken;
  const prompt = `کدوم ${g.title}؟${cmd.value.items.length > 1 ? ` (${item.name})` : ''}`;
  followUp.value = { idx, groupId, prompt };
  try {
    if (settings.speak) await speakAndWait(`کدوم ${g.title}`);
    if (token !== runToken || !followUp.value || state.value !== 'confirm') return;
    const commonF = {
      silenceMs: 1100, maxMs: 7000,
      onPartial: (t) => { partial.value = t; }, onLevel: (v) => { level.value = v; },
      onAutoStop: () => finishFollowUp(s, idx, groupId),
      onDeviceLost: () => stopFollowUp(),
    };
    let s = null;
    if (prefersShenava(ctx) && supportsShenava() && ctx.speech?.shenava_url) {
      try {
        const m = await loadShenavaModel(ctx.speech.shenava_url, {});
        s = await startShenavaSession({ model: m, ...commonF });
      } catch { s = null; } // fall back to vosk below
    }
    if (!s) {
      const model = await loadVoskModel(ctx.speech.model_url, {});
      if (token !== runToken || !followUp.value) return;
      s = await startVoskSession({ model, grammar: nlu.groupGrammar(item, groupId), ...commonF });
    }
    if (!followUp.value || token !== runToken) { s.abort(); return; }
    followSession = s;
  } catch (e) {
    stopFollowUp();
    const m = MIC_ERRORS[e?.code];
    warning.value = m ? `${m[0]} — گزینه را با لمس انتخاب کنید.` : 'گزینه را با لمس انتخاب کنید.';
  }
}
async function finishFollowUp(s, idx, groupId) {
  if (followSession !== s) return;
  followSession = null;
  const res = await s.stop().catch(() => null);
  followUp.value = null; partial.value = ''; level.value = 0;
  const item = cmd.value?.items?.[idx];
  if (!item || state.value !== 'confirm') return;
  const text = res?.text || '';
  const opt = text ? nlu.answerGroup(item, groupId, text) : null;
  if (opt === null) { warning.value = text ? `«${text}» را بین گزینه‌ها پیدا نکردم؛ یکی را لمس کنید یا دوباره بگویید.` : 'چیزی نشنیدم؛ گزینه را لمس کنید.'; return; }
  pickOption(idx, groupId, opt);
  if (settings.conversation && !followUp.value && state.value === 'confirm') {
    clearTimers();
    listenForConfirm('گزینه تغییر کرد. تایید می‌کنید؟');
  }
}
function chooseTable(t) {
  const table = { number: t.table.number, label: t.label, table: t.table };
  const active = (ctx.orders || []).filter((o) => o.type === 'on-table' && (Number(o.table_id) === Number(t.table.id) || String(o.table_number) === String(t.table.number)));
  cmd.value = { ...cmd.value, table, target: active.sort((a, b) => String(b.created_at).localeCompare(String(a.created_at)))[0] || null, targetSource: 'table' };
  rebuildPlan();
}
function useAlternative(text) {
  const meta = { engine: cmd.value?.engine || 'vosk', sttConfidence: cmd.value?.sttConfidence, sttMs: 0 };
  corrections.push({ from: transcript.value, to: text, how: 'alternative' });
  handleText(text, meta);
}
function startEdit() { clearTimers(); editing.value = true; typed.value = transcript.value; nextTick(() => { typeInput.value?.focus(); typeInput.value?.select(); }); }

/* ---------------------------------------------------------------- execute / undo */
let corrections = []; // what the waiter fixed in this command (tuning data)
function auditPayload(outcome, detail = '') {
  const c = cmd.value || {};
  return {
    utterance_id: lastUtteranceId,
    alternatives: (c.heardAlternatives || []).slice(0, 4).map((x) => String(x).slice(0, 300)),
    corrections: corrections.slice(-4).map((x) => ({ from: String(x.from).slice(0, 300), to: String(x.to).slice(0, 300), how: x.how })),
    issues: (c.issues || []).slice(0, 12),
    items: (c.items || []).slice(0, 12).map((i) => ({ menu_id: i.menuId, qty: i.qty, score: i.score, variant: (i.variantLabel || '').slice(0, 200), extras: i.extraIds || [] })),
    table: c.table?.number ?? null,
    transcript: (transcript.value || '').slice(0, 500),
    intent: c.intent || 'unknown',
    outcome,
    order_id: plan.value?.orderId || c.target?.id || null,
    engine: c.engine || null,
    confidence: typeof c.confidence === 'number' ? Number(c.confidence.toFixed(3)) : null,
    detail: String(detail || plan.value?.lines?.join(' | ') || '').slice(0, 500),
    latency_ms: c.timing ? (c.timing.stt_ms || 0) + (c.timing.nlu_ms || 0) : null,
  };
}

async function confirm() {
  const g = canCommit({ state: state.value, dialogAsk: dialogAsk.value, dialogPending: !!dialog?.pending, cmd: cmd.value, plan: plan.value, followUp: followUp.value, busy: busy.value });
  if (!g.ok || !canConfirm.value) {
    clearTimers();
    // never silent: say what is missing and point at it
    const miss = (cmd.value?.items || []).flatMap((it) => (it.groups || []).filter((x) => x.missing)).map((x) => x.title)[0];
    const msg = g.reason === 'no_destination' ? 'برای کدام میز یا بیرون‌بر؟'
      : miss ? `${miss} رو انتخاب کنید.` : g.reason === 'question_pending' ? (dialogAsk.value?.prompt || 'اول به سؤال جواب دهید.')
      : g.reason === 'busy' ? '' : 'یک مورد کامل نیست؛ گزینه‌های مشخص‌شده را انتخاب کنید.';
    if (msg) { warning.value = msg; say(msg); nextTick(() => document.querySelector('.gva-group.is-missing, .gva-warn')?.scrollIntoView?.({ block: 'center', behavior: 'smooth' })); }
    return;
  }
  gate.bump();
  if (typeof navigator !== 'undefined' && navigator.onLine === false) {
    pendingPlan = plan.value;
    setError('اینترنت قطع است', 'چیزی ارسال نشد. پس از اتصال «ارسال دوباره» را بزنید.', false, true);
    return;
  }
  clearTimers();
  // idempotency: one in-flight run, and the same command can't be fired twice within 4 s;
  // the same command again within 30 s needs a second explicit press (a waiter repeating after
  // silence must not create the same order twice — seen in the real log: 4 identical executions)
  const key = JSON.stringify([cmd.value?.intent, plan.value.orderId, plan.value.lines]);
  if (key === lastExecutedKey && Date.now() - lastExecutedAt < 4000) return;
  if (key === lastExecutedKey && Date.now() - lastExecutedAt < 30000 && !duplicateAck) {
    duplicateAck = true; clearTimers(); haptic(20);
    warning.value = 'به تازگی همین سفارش ثبت شد؛ برای ثبت دوباره دکمه را بزنید.';
    say(warning.value);
    return;
  }
  duplicateAck = false;
  busy.value = true; state.value = 'executing';
  const p = plan.value;
  try {
    const fresh = await ensureContext(true);
    const result = await p.run(fresh, { reconcile: () => ensureContext(true) });
    const executedId = Number(result?.orderId || p.orderId || cmd.value?.target?.id) || null;
    const executedType = cmd.value?.intent === 'move_table'
      ? cmd.value.target?.type
      : (p.orderType || cmd.value?.target?.type || cmd.value?.orderType || (cmd.value?.table ? 'on-table' : null));
    const executedTable = cmd.value?.intent === 'move_table'
      ? cmd.value.slots?.toTable?.number
      : (cmd.value?.table?.number ?? cmd.value?.target?.table_number ?? null);
    lastExecutedOrder = executedId && executedType === 'on-table'
      ? { id: executedId, tableNumber: Number(executedTable) || null, expiresAt: Date.now() + 15000 }
      : null;
    lastExecutedKey = key; lastExecutedAt = Date.now();
    let undo = result?.undo || null;
    let text = p.speak;
    if (p.thenSend) {
      const orderId = result?.orderId || p.orderId;
      const after = await ensureContext(true);
      const target = after.orders.find((o) => Number(o.id) === Number(orderId));
      try {
        const sendPlan = buildPlan({ ...cmd.value, intent: 'send_prep', thenSend: false, target }, after);
        const r2 = await sendPlan.run(after, { reconcile: () => ensureContext(true) });
        const u1 = undo; const u2 = r2?.undo;
        undo = u1 || u2 ? async () => { if (u2) await u2(); if (u1) await u1(); } : null;
        text = `${p.speak} و برای آماده‌سازی ارسال شد`;
      } catch (e2) {
        text = `${p.speak}؛ اما ارسال انجام نشد: ${e2.message}`;
      }
    }
    if (result?.concurrent) text = `${text} (سفارش هم‌زمان ویرایش شده بود؛ روی آخرین نسخه اعمال شد)`;
    ctxAt = 0; pendingPlan = null;
    doneText.value = text;
    state.value = 'done';
    pushMsg('bot', `✓ ${text}`, 'ok');
    dialog?.reset();
    haptic([10, 40, 10]);
    say(text);
    logOutcome(fresh, auditPayload('executed'));
    emit('executed', { orderId: result?.orderId || p.orderId, intent: cmd.value?.intent });
    startUndo(undo);
  } catch (e) {
    if (e?.code === 'network' || e?.code === 'context') {
      // nothing confirmed on the server (checked by reconcile) → safe to resend the same plan
      pendingPlan = p;
      setError('ارسال ناموفق بود', 'اتصال برقرار نشد و سفارش ثبت نشده است. «ارسال دوباره» تکراری ثبت نمی‌کند.', false, true);
    } else setError(e?.message || 'انجام نشد', e?.code === 'stale' ? 'اطلاعات تازه شد؛ دوباره بگویید.' : '', true);
    logOutcome(ctx, auditPayload('failed', e?.code || e?.message));
    ctxAt = 0;
  } finally {
    busy.value = false;
  }
}

let pendingPlan = null;
async function resubmit() {
  if (!pendingPlan || busy.value) return;
  plan.value = pendingPlan; state.value = 'confirm'; lastExecutedKey = '';
  await confirm();
}

function startUndo(fn) {
  stopUndo();
  if (!fn) { undoTimer = setTimeout(() => { if (state.value === 'done') reset(); }, 3500); return; }
  undoFn.value = fn; undoLeft.value = UNDO_SECONDS;
  undoTimer = setInterval(() => {
    undoLeft.value--;
    if (undoLeft.value <= 0) { stopUndo(); if (state.value === 'done') reset(); }
  }, 1000);
}
function stopUndo() { clearInterval(undoTimer); clearTimeout(undoTimer); undoTimer = null; undoFn.value = null; }

async function undo() {
  const fn = undoFn.value;
  if (!fn || busy.value) return;
  stopUndo(); busy.value = true;
  try {
    await fn();
    ctxAt = 0;
    lastExecutedKey = ''; duplicateAck = false; // undo allows re-adding the same item without the double press
    doneText.value = 'بازگردانی شد';
    haptic(20);
    logOutcome(ctx, auditPayload('undone'));
    emit('executed', { orderId: plan.value?.orderId, intent: 'undo' });
    undoTimer = setTimeout(() => { if (state.value === 'done') reset(); }, 2000);
  } catch (e) {
    setError('بازگردانی انجام نشد', e?.message || '', false);
  } finally { busy.value = false; }
}

function cancel() {
  gate.bump();
  if (state.value === 'confirm' && plan.value) logOutcome(ctx, auditPayload('cancelled'));
  reset();
}
async function listenForConfirm(q) {
  const token = runToken; const gen = gate.current;
  if (settings.speak && !countdown.value) await speakAndWait(q).catch(() => {});
  if (gate.isStale(gen) || dialogAsk.value || followUp.value) return;
  if (token !== runToken || state.value !== 'confirm' || document.hidden || !open.value || muted.value) return;
  confirmTries = 0;
  startListening({ keepCard: true, mode: cmd.value?.intent === 'add_items' ? 'command' : (settings.handsFree ? 'confirm' : 'command') });
}
/** hands-free confirm: yes → execute, «لغو» → cancel, «نه» → ask what to change, nothing/unsure → one silent retry, then buttons */
async function handleConfirmReply(res) {
  const t = normalizeFa(res.text || '');
  if (dialogAsk.value || followUp.value || !plan.value?.run || !cmd.value) { if (state.value === 'processing') state.value = dialogAsk.value ? 'ask' : 'confirm'; return; }
  state.value = 'confirm';
  const unknownWords = Math.max(0, Number(res.unk) || 0);
  const confidence = confidenceAfterUnknowns(res.confidence ?? 0, (res.words || []).length, unknownWords);
  const sure = t && isReliableTranscription(confidence, unknownWords, 0.5);
  if (!sure) {
    if (confLevel.value !== 'medium' && confirmTries++ < 1 && open.value && !muted.value && !document.hidden) { startListening({ keepCard: true, mode: 'confirm' }); return; }
    warning.value = t ? `مطمئن نشدم («${res.text}»)؛ دکمه را بزنید یا دوباره بگویید.` : '';
    return;
  }
  pushMsg('user', res.text);
  // auto-commit running: any stop word just pauses it (nothing is sent)
  if (countdown.value > 0 && STOP_RE.test(t) && !CONFIRM_CANCEL_RE.test(t)) { clearTimers(); warning.value = 'ثبت خودکار متوقف شد؛ ویرایش کنید یا «تایید» بزنید.'; return; }
  if (CONFIRM_CANCEL_RE.test(t)) { pushMsg('bot', 'لغو شد.'); say('لغو شد'); cancel(); return; }
  if (/(^| )(نه|نخیر|خیر|اشتباه|عوض|صبر)( |$)/.test(t)) {
    const q = 'چی رو عوض کنم؟';
    pushMsg('bot', q);
    correctionPrefix = 'نه';
    if (settings.speak) await speakAndWait(q).catch(() => {});
    if (state.value === 'confirm' && open.value && !muted.value) startListening({ keepCard: true });
    return;
  }
  if (isStandaloneConfirmation(t)) { await confirm(); return; }
  warning.value = 'متوجه نشدم؛ «آره» یا «نه» بگویید یا دکمه را بزنید.';
}

/** end the current command but keep the conversation bubbles */
function softReset() {
  gate.bump();
  correctionPrefix = ''; repeatAsked = 0;
  abortSession(); clearTimers(); stopUndo(); stopFollowUp();
  lastExecutedOrder = null; listeningAfterExecution = null;
  dialog?.reset(); dialogAsk.value = null; aiClarification.value = null; corrections = [];
  state.value = 'idle'; plan.value = null; cmd.value = null; warning.value = ''; partial.value = '';
}
function reset() {
  gate.bump();
  dialog?.reset(); dialogAsk.value = null; aiClarification.value = null;
  abortSession(); clearTimers(); stopUndo(); stopFollowUp();
  lastExecutedOrder = null; listeningAfterExecution = null;
  corrections = [];
  pendingPlan = null; Object.keys(expanded).forEach((k) => delete expanded[k]);
  state.value = 'idle'; plan.value = null; cmd.value = null; warning.value = ''; partial.value = ''; editing.value = false;
}
function close() { if (state.value === 'confirm') cancel(); else reset(); messages.value = []; open.value = false; showSettings.value = false; }
function trapPanelTab(e) {
  const panel = panelElement.value;
  if (!panel) return;
  const focusable = [...panel.querySelectorAll('button:not(:disabled), input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [href], [tabindex]:not([tabindex="-1"])')]
    .filter((element) => element.getClientRects().length && !element.hasAttribute('hidden'));
  if (!focusable.length) { e.preventDefault(); return; }
  const first = focusable[0];
  const last = focusable[focusable.length - 1];
  if (e.shiftKey && (document.activeElement === first || !panel.contains(document.activeElement))) {
    e.preventDefault();
    last.focus();
  } else if (!e.shiftKey && (document.activeElement === last || !panel.contains(document.activeElement))) {
    e.preventDefault();
    first.focus();
  }
}
function onEscape() {
  if (followUp.value) { stopFollowUp(); return; }
  if (state.value === 'listening' || state.value === 'loading') { abortSession(); state.value = dialogAsk.value ? 'ask' : (plan.value?.run && cmd.value ? 'confirm' : 'idle'); return; }
  if (state.value === 'confirm' || state.value === 'ask') { pushMsg('bot', 'لغو شد.'); cancel(); return; }
  close();
}

/* ---------------------------------------------------------------- lifecycle */
let themeObserver = null; let motionMq = null;
const onMotion = () => { reducedMotion.value = !!motionMq?.matches; };
const onVoices = () => { hasVoice.value = !!persianVoice(); };
const onVisibility = () => {
  if (document.hidden) {
    if (state.value === 'listening') { abortSession(); state.value = 'idle'; }
    stopFollowUp();
    if (countdown.value > 0) { clearTimers(); warning.value = 'تایید خودکار متوقف شد؛ دستی تایید کنید.'; } // never auto-submit unseen
  } else {
    ctxAt = 0; // other waiters may have changed orders while hidden
  }
};

onMounted(() => {
  readTheme();
  themeObserver = new MutationObserver(readTheme);
  themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
  const shell = document.querySelector('.garcon-root') || document.querySelector('.app-shell');
  if (shell) themeObserver.observe(shell, { attributes: true, attributeFilter: ['data-theme'] });
  motionMq = window.matchMedia?.('(prefers-reduced-motion: reduce)'); onMotion();
  motionMq?.addEventListener?.('change', onMotion);
  if (typeof speechSynthesis !== 'undefined') { onVoices(); speechSynthesis.addEventListener?.('voiceschanged', onVoices); }
  window.addEventListener('keydown', onKeyDown);
  window.addEventListener('keyup', onKeyUp);
  document.addEventListener('visibilitychange', onVisibility);
});

onBeforeUnmount(() => {
  abortSession(); clearTimers(); stopUndo();
  themeObserver?.disconnect();
  motionMq?.removeEventListener?.('change', onMotion);
  if (typeof speechSynthesis !== 'undefined') speechSynthesis.removeEventListener?.('voiceschanged', onVoices);
  window.removeEventListener('keydown', onKeyDown);
  window.removeEventListener('keyup', onKeyUp);
  document.removeEventListener('visibilitychange', onVisibility);
});

let speakPoll = null;
watch(open, (v) => {
  clearInterval(speakPoll); speakPoll = null; speaking.value = false;
  if (v && typeof speechSynthesis !== 'undefined') speakPoll = setInterval(() => { speaking.value = !!speechSynthesis.speaking; }, 150);
  void nextTick(() => {
    if (v) panelElement.value?.querySelector('.gva-closebtn')?.focus({ preventScroll: true });
    else launcherElement.value?.focus({ preventScroll: true });
  });
});
watch(state, (s, p) => {
  if (s === 'listening') blip('start');
  else if (p === 'listening' && s === 'processing') blip('end');
  else if (s === 'done') blip('ok');
  else if (s === 'error') blip('err');
});
onBeforeUnmount(() => { clearInterval(speakPoll); try { actx?.close(); } catch { /* ignore */ } });

defineExpose({ runText, startListening, open: () => { open.value = true; } });
</script>

<style scoped>
.gva {
  --gva-accent: #e32652; --gva-accent-2: #fa7f28; --b1: #e32652; --b2: #ef5a7c; --b3: #e83d64; --b-warm: #fa7f28; --b-gold: #fbbf24; --b-violet: #7c3aed; --gva-danger: #e5484d; --gva-ok: #16a34a;
  --gva-bg: rgba(255, 255, 255, 0.86); --gva-fg: #14141a; --gva-muted: #6b6b78; --gva-line: rgba(20, 20, 40, 0.09);
  --gva-chip: rgba(109, 93, 252, 0.08); --gva-shadow: 0 18px 50px -12px rgba(30, 20, 80, 0.35);
  position: fixed; inset-inline-start: calc(1rem + env(safe-area-inset-left, 0px)); bottom: calc(var(--gva-bottom) + env(safe-area-inset-bottom, 0px));
  z-index: 1400; font-family: inherit; color: var(--gva-fg); display: flex; flex-direction: column; align-items: flex-start; gap: .75rem; pointer-events: none;
}
.gva[data-theme='dark'] {
  --gva-bg: rgba(22, 22, 30, 0.86); --gva-fg: #f2f2f7; --gva-muted: #a0a0b2; --gva-line: rgba(255, 255, 255, 0.09);
  --gva-chip: rgba(140, 128, 255, 0.16); --gva-shadow: 0 18px 50px -12px rgba(0, 0, 0, 0.7);
}
.gva > * { pointer-events: auto; }
.gva-ic { width: 1.1em; height: 1.1em; flex: none; }

/* orb */
.gva-orb {
  position: relative; width: 3.25rem; height: 3.25rem; border-radius: 999px; border: 0; cursor: pointer; color: #fff; display: grid; place-items: center;
  background: radial-gradient(120% 120% at 30% 20%, var(--gva-accent-2), var(--gva-accent) 60%, #3b2fd1); box-shadow: var(--gva-shadow);
  touch-action: none; user-select: none; -webkit-user-select: none; -webkit-tap-highlight-color: transparent; transition: transform .2s ease;
}
.gva-orb .gva-ic { width: 1.4rem; height: 1.4rem; position: relative; z-index: 2; }
.gva-orb:hover { transform: translateY(-1px) scale(1.04); }
.gva-orb:active { transform: scale(.96); }
.gva-orb:focus-visible { outline: 3px solid color-mix(in srgb, var(--gva-accent) 45%, transparent); outline-offset: 3px; }
.gva-orb__glow, .gva-orb__ring { position: absolute; inset: 0; border-radius: inherit; pointer-events: none; }
.gva-orb__glow { background: inherit; filter: blur(10px); opacity: 0; transition: opacity .2s; z-index: 0; }
.gva-orb.is-listening { background: radial-gradient(120% 120% at 30% 20%, #ff8a8a, var(--gva-danger) 60%, #b4232a); }
.gva-orb.is-listening .gva-orb__glow { opacity: .8; transform: scale(calc(1 + var(--gva-level) * .7)); }
.gva-orb.is-listening .gva-orb__ring { box-shadow: 0 0 0 calc(var(--gva-level) * 14px) rgba(229, 72, 77, .25); transition: box-shadow 80ms linear; }
.gva-orb.is-busy .gva-orb__ring { animation: gva-breathe 1.6s ease-in-out infinite; }
.gva-orb__progress { position: absolute; inset: -4px; width: calc(100% + 8px); height: calc(100% + 8px); transform: rotate(-90deg); z-index: 3; }
.gva-orb__progress circle { fill: none; stroke: #fff; stroke-width: 2.2; stroke-linecap: round; stroke-dasharray: 103.7; transition: stroke-dashoffset .2s; }

/* panel */
.gva-panel {
  width: min(25rem, calc(100vw - 1.4rem)); max-height: min(76vh, 38rem); display: flex; flex-direction: column; overflow: hidden;
   backdrop-filter: blur(18px) saturate(1.4); -webkit-backdrop-filter: blur(18px) saturate(1.4);
  border: 1px solid var(--gva-line); border-radius: 1.4rem; box-shadow: var(--gva-shadow); transform-origin: bottom left;
}
.gva-head { display: flex; align-items: center; justify-content: space-between; padding: .7rem .8rem .5rem 1rem; gap: .75rem; }
.gva-head__persona { display: flex; align-items: center; gap: .55rem; min-width: 0; }
.gva-head__avatar { width: 2rem; height: 2rem; border-radius: .75rem; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, var(--gva-accent), var(--gva-accent-2)); box-shadow: inset 0 1px 0 rgba(255,255,255,.25); }
.gva-cloudmark { position: relative; display: block; width: 1rem; height: .48rem; border-radius: 999px; background: currentColor; }
.gva-cloudmark::before, .gva-cloudmark::after { content: ""; position: absolute; bottom: .12rem; border-radius: 50%; background: currentColor; }
.gva-cloudmark::before { width: .52rem; height: .52rem; inset-inline-start: .08rem; }
.gva-cloudmark::after { width: .4rem; height: .4rem; inset-inline-end: .08rem; }
.gva-head__persona > div { display: flex; flex-direction: column; gap: .2rem; min-width: 0; }
.gva-head__persona strong { font-size: .84rem; }
.gva-head__title { display: flex; align-items: center; gap: .45rem; font-weight: 700; font-size: .95rem; }
.gva-head__title .gva-ic { color: var(--gva-accent); }
.gva-head__actions { display: flex; gap: .15rem; }
.gva-badge { display: inline-flex; align-items: center; gap: .3rem; font-size: .68rem; font-weight: 600; padding: .12rem .45rem; border-radius: 999px; background: var(--gva-chip); color: var(--gva-accent); }
.gva-badge__dot { width: .42rem; height: .42rem; border-radius: 999px; background: currentColor; display: inline-block; }
.gva-statechip { font-size: .72rem; font-weight: 700; padding: .28rem .56rem; border-radius: 999px; background: color-mix(in srgb, var(--gva-chip) 60%, transparent); border: 1px solid var(--gva-line); color: var(--gva-fg); }
.gva-statechip.is-listening { background: color-mix(in srgb, var(--gva-danger) 16%, transparent); color: var(--gva-danger); border-color: color-mix(in srgb, var(--gva-danger) 35%, transparent); }
.gva-statechip.is-thinking { background: color-mix(in srgb, var(--b-warm) 16%, transparent); color: var(--gva-accent-2); border-color: color-mix(in srgb, var(--b-warm) 35%, transparent); }
.gva-statechip.is-speaking { background: color-mix(in srgb, var(--gva-ok) 14%, transparent); color: var(--gva-ok); border-color: color-mix(in srgb, var(--gva-ok) 35%, transparent); }
.gva-statechip.is-muted { background: color-mix(in srgb, var(--gva-muted) 12%, transparent); color: var(--gva-muted); }
.gva-iconbtn { border: 0; background: transparent; color: var(--gva-muted); width: 2rem; height: 2rem; border-radius: .6rem; display: grid; place-items: center; cursor: pointer; }
.gva-iconbtn:hover:not(:disabled), .gva-iconbtn[aria-pressed='true'] { background: var(--gva-chip); color: var(--gva-fg); }
.gva-iconbtn:disabled { opacity: .4; cursor: default; }
.gva-iconbtn--sm { width: 1.6rem; height: 1.6rem; }
.gva-settings { margin: 0 .8rem .4rem; padding: .7rem .8rem; border-radius: .9rem; background: var(--gva-chip); display: grid; gap: .45rem; font-size: .82rem; }
.gva-switch { display: flex; align-items: center; gap: .5rem; cursor: pointer; }
.gva-switch input { accent-color: var(--gva-accent); width: 1rem; height: 1rem; }
.gva-body { padding: .3rem 1rem .8rem; overflow-y: auto; overflow-x: hidden; min-height: 5.5rem; min-width: 0; box-sizing: border-box; }
.gva-muted { color: var(--gva-muted); font-size: .8rem; margin: 0; }
.gva-strong { font-weight: 700; margin: 0; font-size: .95rem; }
.gva-heard { font-size: .78rem; color: var(--gva-muted); margin: .5rem 0 0; }
.gva-idle { display: grid; gap: 1.25rem; padding: .8rem .25rem .2rem; }
.gva-idle__lead { display: flex; align-items: center; gap: .9rem; width: min(100%, 32rem); box-sizing: border-box; padding: 1rem 1.1rem; border-radius: 1.25rem; text-align: start; background: linear-gradient(135deg, color-mix(in srgb, var(--gva-surface) 88%, transparent), color-mix(in srgb, var(--gva-chip) 75%, transparent)); border: 1px solid var(--gva-line); box-shadow: 0 18px 50px -42px rgba(28, 38, 80, .55); }
.gva-idle__avatar { width: 2.8rem; height: 2.8rem; flex: none; display: grid; place-items: center; border-radius: 1rem; background: linear-gradient(135deg, var(--gva-accent), var(--gva-accent-2)); color: #fff; box-shadow: 0 10px 26px -12px color-mix(in srgb, var(--gva-accent) 72%, transparent); }
.gva-idle__eyebrow { margin: 0; color: var(--gva-muted); font-size: .72rem; font-weight: 700; }
.gva-idle__lead .gva-strong { margin: .12rem 0 .18rem; }
.gva-idle__examples { display: grid; justify-items: center; gap: .55rem; }
.gva-idle__quick { display: flex; flex-wrap: wrap; gap: .45rem; }
.gva-idle__quick .gva-chip { min-height: 2.5rem; padding-inline: .9rem; background: color-mix(in srgb, var(--gva-surface) 78%, transparent); }
kbd { font: inherit; font-size: .72rem; padding: 0 .3rem; border: 1px solid var(--gva-line); border-radius: .3rem; }

.gva-loading, .gva-done, .gva-error, .gva-listening { display: flex; flex-direction: column; align-items: center; text-align: center; gap: .5rem; padding: .6rem 0; }
.gva-progress { width: 100%; height: .4rem; border-radius: 999px; background: var(--gva-chip); overflow: hidden; }
.gva-progress span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--gva-accent), var(--gva-accent-2)); transition: width .2s; }
.gva-progress.is-indeterminate span { width: 35% !important; animation: gva-indet 1.2s ease-in-out infinite; }

.gva-wave { display: flex; align-items: center; gap: 4px; height: 2.6rem; }
.gva-wave i {
  width: 4px; border-radius: 4px; background: linear-gradient(var(--gva-accent-2), var(--gva-accent));
  height: calc(10% + var(--gva-level) * 90% * (1 - (var(--i) - 7) * (var(--i) - 7) / 49)); min-height: 4px; transition: height 70ms linear;
  animation: gva-wave 1s ease-in-out infinite; animation-delay: calc(var(--i) * -70ms);
}
.gva-partial { font-size: 1.02rem; font-weight: 600; margin: 0; min-height: 1.5em; }
.gva-partial.is-empty { color: var(--gva-muted); font-weight: 500; font-size: .9rem; }

.gva-card { display: grid; gap: .55rem; }
.gva-card__top { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
.gva-verb { font-size: .72rem; font-weight: 700; padding: .18rem .55rem; border-radius: 999px; color: #fff; background: linear-gradient(90deg, var(--gva-accent), var(--gva-accent-2)); }
.gva-card.is-danger .gva-verb { background: var(--gva-danger); }
.gva-card__title { font-weight: 700; font-size: .95rem; }
.gva-lines { list-style: none; margin: 0; padding: 0; display: grid; gap: .4rem; }
.gva-lines--plain li { font-size: .88rem; padding: .15rem 0; }
.gva-line { padding: .45rem .5rem; border-radius: .8rem; background: var(--gva-chip); display: grid; gap: .35rem; }
.gva-line__main { display: flex; align-items: center; gap: .5rem; min-width: 0; }
.gva-line__name { flex: 1; min-width: 0; overflow-wrap: anywhere; font-size: .9rem; font-weight: 600; }
.gva-line__name small { color: var(--gva-muted); font-weight: 500; }
.gva-qty { display: inline-flex; align-items: center; gap: .15rem; background: var(--gva-bg); border-radius: 999px; padding: .1rem; }
.gva-qty button { border: 0; background: transparent; color: var(--gva-fg); width: 1.5rem; height: 1.5rem; border-radius: 999px; display: grid; place-items: center; cursor: pointer; }
.gva-qty button:disabled { opacity: .3; }
.gva-qty span { min-width: 1.3rem; text-align: center; font-weight: 700; font-size: .85rem; }
.gva-chips { display: flex; flex-wrap: wrap; gap: .35rem; align-items: center; min-width: 0; }
.gva-chips__label { font-size: .74rem; color: var(--gva-muted); width: 100%; }
.gva-chip { max-width: 100%; box-sizing: border-box; overflow-wrap: anywhere; white-space: normal; border: 1px solid color-mix(in srgb, var(--gva-accent) 35%, transparent); background: transparent; color: var(--gva-fg); font: inherit; font-size: .78rem; padding: .25rem .6rem; border-radius: 999px; cursor: pointer; transition: background .15s, transform .15s; }
.gva-chip:hover { background: var(--gva-chip); }
.gva-chip.is-active { background: var(--gva-accent); color: #fff; border-color: transparent; }
.gva-chip--soft { border-color: var(--gva-line); }
.gva-chip:disabled { opacity: .4; cursor: not-allowed; text-decoration: line-through; }
.gva-chip small { opacity: .75; font-size: .68rem; }
.gva-group .gva-chip { min-height: 34px; padding: .3rem .7rem; }
.gva-group.is-missing { border: 1px dashed #f59e0b; border-radius: 10px; padding: .35rem; background: color-mix(in srgb, #f59e0b 8%, transparent); }
.gva-group.is-missing .gva-chips__label { color: #b45309; font-weight: 700; }
.gva-chip--mic { display: inline-flex; align-items: center; justify-content: center; min-width: 34px; }
.gva-chip--mic.is-listening { background: #ef4444; color: #fff; border-color: transparent; animation: gva-pulse 1s infinite; }
.gva-more { background: none; border: 0; color: var(--gva-accent); font: inherit; font-size: .74rem; padding: .15rem 0; cursor: pointer; align-self: flex-start; }
.gva-line__price { font-size: .78rem; color: var(--gva-muted); white-space: nowrap; font-variant-numeric: tabular-nums; }
.gva-listen-title { display: flex; gap: .45rem; align-items: center; justify-content: center; font-weight: 700; margin: 0; }
.gva-listen-hint { font-size: .74rem; margin: 0; text-align: center; }
.gva-linkbtn { background: none; border: 0; color: var(--gva-accent); font: inherit; font-size: .74rem; cursor: pointer; padding: 0 .25rem; }
.gva-switch--select { justify-content: space-between; }
.gva-switch--select select { font: inherit; font-size: .8rem; border-radius: 8px; padding: .15rem .4rem; background: transparent; color: inherit; border: 1px solid var(--gva-line); }
.gva-follow { display: flex; gap: .4rem; align-items: center; font-size: .82rem; margin: 0; color: var(--gva-fg); }
.gva-follow em { color: var(--gva-muted); font-style: normal; }
.gva-dot { width: 8px; height: 8px; border-radius: 50%; background: #ef4444; animation: gva-pulse 1s infinite; }
@keyframes gva-pulse { 50% { opacity: .45; } }
.gva--reduced .gva-dot, .gva--reduced .gva-chip--mic.is-listening { animation: none; }
.gva-chips--examples { justify-content: center; margin-top: .5rem; }
.gva-idle { text-align: center; padding: .4rem 0; }
.gva-warn { display: flex; gap: .35rem; align-items: flex-start; font-size: .8rem; color: #b45309; margin: 0; }
.gva[data-theme='dark'] .gva-warn { color: #fbbf24; }

.gva-actions { display: flex; gap: .45rem; flex-wrap: wrap; justify-content: center; margin-top: .25rem; }
.gva-btn { display: inline-flex; align-items: center; gap: .35rem; border: 1px solid var(--gva-line); background: var(--gva-bg); color: var(--gva-fg); font: inherit; font-size: .85rem; font-weight: 600; padding: .45rem .9rem; border-radius: .8rem; cursor: pointer; transition: transform .12s, filter .12s; }
.gva-btn:hover:not(:disabled) { filter: brightness(.97); }
.gva-btn:active:not(:disabled) { transform: scale(.97); }
.gva-btn:disabled { opacity: .55; cursor: default; }
.gva-btn--primary { background: linear-gradient(90deg, var(--gva-accent), color-mix(in srgb, var(--gva-accent) 70%, var(--gva-accent-2))); color: #fff; border-color: transparent; }
.gva-btn--danger { background: var(--gva-danger); }
.gva-btn--ghost { background: transparent; border-color: transparent; color: var(--gva-muted); }
.gva-countdown { width: 1.25rem; height: 1.25rem; border-radius: 999px; display: grid; place-items: center; font-size: .7rem; background: conic-gradient(#fff calc(var(--p) * 360deg), rgba(255,255,255,.3) 0); color: var(--gva-accent); font-weight: 800; }
.gva-done__icon { width: 2.6rem; height: 2.6rem; border-radius: 999px; display: grid; place-items: center; background: color-mix(in srgb, var(--gva-ok) 15%, transparent); color: var(--gva-ok); animation: gva-pop .35s cubic-bezier(.2, 1.4, .4, 1); }
.gva-done__icon .gva-ic { width: 1.4rem; height: 1.4rem; }
.gva-error__icon { color: var(--gva-danger); width: 1.8rem; height: 1.8rem; }

.gva-type { display: flex; align-items: center; gap: .4rem; padding: .5rem .6rem .6rem 1rem; border-top: 1px solid var(--gva-line); }
.gva-type input { flex: 1; min-width: 0; border: 0; background: transparent; color: var(--gva-fg); font: inherit; font-size: .88rem; outline: none; padding: .35rem 0; }
.gva-type input::placeholder { color: var(--gva-muted); }

.gva-spin { animation: gva-spin 1s linear infinite; }
.gva-pop-enter-active, .gva-pop-leave-active { transition: opacity .18s ease, transform .22s cubic-bezier(.2, .9, .3, 1.2); }
.gva-pop-enter-from, .gva-pop-leave-to { opacity: 0; transform: translateY(8px) scale(.96); }

@keyframes gva-spin { to { transform: rotate(360deg); } }
@keyframes gva-breathe { 0%, 100% { box-shadow: 0 0 0 0 rgba(109, 93, 252, .35); } 50% { box-shadow: 0 0 0 9px rgba(109, 93, 252, 0); } }
@keyframes gva-indet { 0% { transform: translateX(120%); } 100% { transform: translateX(-320%); } }
@keyframes gva-wave { 0%, 100% { opacity: .75; } 50% { opacity: 1; } }
@keyframes gva-pop { from { transform: scale(.5); opacity: 0; } to { transform: scale(1); opacity: 1; } }

.gva--reduced *, .gva--reduced *::before, .gva--reduced *::after { animation: none !important; transition: none !important; }

/* ---------- v3: minimal voice mode, Garcon brand palette (--brand-500 #e32652 / 600 #e83d64 / 700 #ef5a7c, accent violet, warm) ---------- */
.gva {
  font-family: 'BBC Reith Qalam', Vazirmatn, vazir, Tahoma, sans-serif;
  --gva-screen: #f7f8fc; --gva-surface: rgba(255, 255, 255, .78); --gva-surface-2: #eceef5; --gva-bg: #ffffff; --gva-fg: #1d1d1d; --gva-muted: #6b6b70;
  --gva-line: rgba(0, 0, 0, 0.08); --gva-chip: rgba(227, 38, 82, 0.08); --gva-glow: .55;
}
.gva[data-theme='dark'] {
  --gva-screen: #0b0d16; --gva-surface: rgba(24, 27, 40, .78); --gva-surface-2: #1e2230; --gva-bg: #121522; --gva-fg: #f4f4f5; --gva-muted: #a0a4b4;
  --gva-line: rgba(255, 255, 255, 0.08); --gva-chip: rgba(239, 90, 124, 0.14); --gva-glow: .8;
}
.gva-panel {
  position: fixed; inset: 0; width: auto; max-height: none; border-radius: 0; border: 0; box-shadow: none; overflow: hidden;
  display: flex; flex-direction: column;  backdrop-filter: none; -webkit-backdrop-filter: none;
  padding: env(safe-area-inset-top, 0) env(safe-area-inset-right, 0) 0 env(safe-area-inset-left, 0); color: var(--gva-fg);
}
.gva-aura {
  position: absolute; inset: 0; pointer-events: none; z-index: 0;
  background: radial-gradient(52% 40% at 50% 78%, color-mix(in srgb, var(--b1) 11%, transparent), transparent 74%),
              radial-gradient(38% 30% at 64% 58%, color-mix(in srgb, #8da9ff 12%, transparent), transparent 72%);
  opacity: calc(var(--gva-glow) * (.55 + var(--gva-level) * .9)); transition: opacity .25s;
}
.gva-panel > :not(.gva-aura):not(.gva-settings) { position: relative; z-index: 1; }
.gva-head { display: flex; justify-content: space-between; align-items: center; padding: .9rem 1.1rem .4rem; border: 0; max-width: none; width: 100%; box-sizing: border-box; }
.gva-badge { display: inline-flex; align-items: center; gap: .35rem; background: var(--gva-surface); color: var(--gva-muted); font-size: .72rem; padding: .25rem .65rem; }
.gva-badge__dot { width: .4rem; height: .4rem; border-radius: 50%; background: #16a34a; box-shadow: 0 0 0 3px rgba(22, 163, 74, .18); }
.gva-statechip { font-size: .74rem; font-weight: 600; color: var(--gva-muted); padding: .25rem .7rem; border-radius: 999px; border: 1px solid var(--gva-line); }
.gva-statechip.is-listening { color: var(--b2); border-color: color-mix(in srgb, var(--b1) 40%, transparent); }
.gva-statechip.is-thinking { color: var(--b-warm); border-color: color-mix(in srgb, var(--b-warm) 40%, transparent); }
.gva-statechip.is-speaking { color: var(--b-violet); border-color: color-mix(in srgb, var(--b-violet) 40%, transparent); }
.gva[data-theme='dark'] .gva-statechip.is-speaking { color: #a78bfa; }

/* Service activity area above the voice controls */
.gva-body { flex: 1; min-height: 0; overflow-y: auto; padding: .5rem 1rem 1rem; scroll-behavior: smooth;
  -webkit-mask-image: linear-gradient(to bottom, transparent 0, #000 1.5rem, #000 calc(100% - 1rem), transparent 100%); mask-image: linear-gradient(to bottom, transparent 0, #000 1.5rem, #000 calc(100% - 1rem), transparent 100%); }
.gva-workspace { width: 100%; max-width: 40rem; min-width: 0; box-sizing: border-box; margin: 0 auto; min-height: 100%; display: flex; flex-direction: column; justify-content: flex-end; gap: .55rem; }
.gva-idle { text-align: center; display: grid; justify-items: center; gap: .35rem; padding: 0 0 .5rem; }
.gva-idle .gva-strong { font-size: 1.35rem; font-weight: 700; letter-spacing: -.01em; }
.gva-msg { max-width: min(100%, 34rem); box-sizing: border-box; align-self: center; padding: .7rem 1rem; border: 1px solid var(--gva-line); border-radius: 1rem; font-size: .92rem; line-height: 1.75; white-space: pre-wrap; word-break: break-word; }
.gva-msg--user { align-self: center; background: color-mix(in srgb, var(--gva-surface) 58%, transparent); color: var(--gva-muted); border-inline-start: 3px solid color-mix(in srgb, var(--b1) 48%, transparent); font-size: .84rem; }
.gva-msg--bot { align-self: center; width: min(100%, 34rem); background: color-mix(in srgb, var(--gva-surface) 82%, transparent); color: var(--gva-fg); box-shadow: 0 12px 35px -30px rgba(20, 26, 50, .65); }
.gva-msg.is-warn { background: color-mix(in srgb, var(--b-warm) 14%, transparent); padding-inline: .9rem; }
.gva-msg.is-error { background: color-mix(in srgb, var(--b1) 13%, transparent); padding-inline: .9rem; }
.gva-msg.is-ok { background: color-mix(in srgb, #16a34a 14%, transparent); padding-inline: .9rem; }
.gva-card.gva-msg { max-width: min(100%, 32rem); width: 100%; min-width: 0; box-sizing: border-box; white-space: normal; padding: .85rem .95rem; background: var(--gva-surface); border: 1px solid var(--gva-line); border-radius: 1.4rem; box-shadow: 0 10px 40px -24px rgba(0, 0, 0, .5); animation: gva-rise .32s cubic-bezier(.2, .9, .3, 1.1); }
.gva-card.is-danger { border-color: color-mix(in srgb, var(--b1) 45%, transparent); }
.gva-card.is-dim { opacity: .7; }
.gva-line { background: var(--gva-bg); border: 1px solid var(--gva-line); border-radius: 1rem; }
.gva-qty { background: var(--gva-surface-2); }
.gva-verb { background: linear-gradient(90deg, var(--b1), var(--b2)); }
.gva-chip { border-color: var(--gva-line); background: var(--gva-bg); transition: background .15s, transform .12s, border-color .15s; }
.gva-chip:hover { border-color: color-mix(in srgb, var(--b1) 45%, transparent); background: var(--gva-chip); }
.gva-chip:active { transform: scale(.96); }
.gva-chip.is-active { background: linear-gradient(135deg, var(--b1), var(--b2)); color: #fff; }
.gva-btn { border-radius: 999px; background: var(--gva-bg); padding: .5rem 1.1rem; transition: transform .12s, box-shadow .2s, filter .15s; }
.gva-btn--primary { background: linear-gradient(135deg, var(--b1), var(--b2)); color: #fff; border-color: transparent; box-shadow: 0 8px 22px -10px color-mix(in srgb, var(--b1) 80%, transparent); }
.gva-btn--primary:hover:not(:disabled) { filter: brightness(1.06); box-shadow: 0 10px 28px -10px color-mix(in srgb, var(--b1) 90%, transparent); }
.gva-btn--danger { background: linear-gradient(135deg, #b91c3c, var(--b1)); }
.gva-countdown { color: var(--b1); }
.gva-more, .gva-linkbtn { color: var(--b2); }
.gva-ask { align-self: flex-end; justify-content: flex-end; }
.gva-ask .gva-chip { font-size: .9rem; padding: .5rem .9rem; }
.gva-ask kbd { opacity: .55; margin-inline-end: .2rem; }
.gva-typing { align-self: flex-end; display: flex; align-items: center; gap: .3rem; padding: .4rem .2rem; }
.gva-typing span { width: .42rem; height: .42rem; border-radius: 999px; background: linear-gradient(135deg, var(--b1), var(--b-warm)); animation: gva-dots 1s ease-in-out infinite; }
.gva-typing span:nth-child(2) { animation-delay: .15s; } .gva-typing span:nth-child(3) { animation-delay: .3s; }
.gva-progress span { background: linear-gradient(90deg, var(--b1), var(--b-warm)); }

/* «+» sheet */
.gva-settings {
  position: absolute; z-index: 3; inset-inline: 0; bottom: calc(4.6rem + env(safe-area-inset-bottom, 0px)); margin: 0 auto; width: min(40rem, calc(100% - 1.5rem)); box-sizing: border-box;
  max-height: 62vh; overflow-y: auto; padding: 1rem 1.1rem; border-radius: 1.5rem; background: color-mix(in srgb, var(--gva-surface) 88%, transparent);
  backdrop-filter: blur(22px) saturate(1.3); -webkit-backdrop-filter: blur(22px) saturate(1.3); border: 1px solid var(--gva-line); box-shadow: 0 24px 60px -20px rgba(0, 0, 0, .55); gap: .55rem;
}
.gva-sheet__title { margin: .2rem 0 0; font-size: .74rem; font-weight: 700; color: var(--gva-muted); }
.gva-settings .gva-chips--examples { justify-content: flex-start; margin: 0; }
.gva-switch input { accent-color: var(--b1); }

/* orb stage */
.gva-stage { display: grid; justify-items: center; gap: .55rem; padding: .4rem 1rem .9rem; }
.gva-sphere {
  --s: clamp(8.5rem, 30vmin, 12rem);
  position: relative; width: var(--s); height: var(--s); border: 0; padding: 0; background: none; cursor: pointer; border-radius: 50%;
  touch-action: none; user-select: none; -webkit-user-select: none; -webkit-tap-highlight-color: transparent;
  transform: scale(calc(1 + var(--gva-level) * .16)); transition: transform 90ms linear, width .45s cubic-bezier(.2, .9, .3, 1), height .45s cubic-bezier(.2, .9, .3, 1), filter .4s, opacity .4s;
}
.gva-panel.has-chat .gva-sphere { --s: clamp(5rem, 16vmin, 6.5rem); }
.gva-sphere:focus-visible { outline: 3px solid color-mix(in srgb, var(--b1) 55%, transparent); outline-offset: 6px; }
.gva-sphere__halo {
  position: absolute; inset: -22%; border-radius: 50%; pointer-events: none;
  background: radial-gradient(circle, color-mix(in srgb, var(--b1) 55%, transparent) 0%, color-mix(in srgb, var(--b-violet) 18%, transparent) 40%, transparent 68%);
  filter: blur(16px); opacity: calc(var(--gva-glow) * (.5 + var(--gva-level) * 1.1)); transform: scale(calc(1 + var(--gva-level) * .45)); transition: opacity .3s, transform 90ms linear;
}
.gva-sphere__body {
  position: absolute; inset: 0; border-radius: 50%; overflow: hidden; isolation: isolate;
  background:
    radial-gradient(120% 90% at 50% 105%, var(--b-warm) 0%, transparent 55%),
    radial-gradient(90% 80% at 15% 20%, var(--b2) 0%, transparent 60%),
    radial-gradient(80% 80% at 90% 35%, var(--b-violet) 0%, transparent 60%),
    linear-gradient(170deg, var(--b3), var(--b1) 55%, #9d1640);
  box-shadow: inset 0 -14px 34px rgba(0, 0, 0, .28), inset 0 10px 30px rgba(255, 255, 255, .18), 0 26px 70px -18px color-mix(in srgb, var(--b1) 75%, transparent);
  animation: gva-breath 4.5s ease-in-out infinite, gva-turn 24s linear infinite;
}
.gva-cloud { position: absolute; border-radius: 50%; pointer-events: none; mix-blend-mode: screen; filter: blur(7px);
  background: radial-gradient(closest-side, rgba(255, 255, 255, .95), rgba(255, 255, 255, .35) 55%, rgba(255, 255, 255, 0)); }
.gva-cloud--1 { width: 78%; height: 42%; left: -14%; top: 46%; animation: gva-drift1 9s ease-in-out infinite alternate; }
.gva-cloud--2 { width: 62%; height: 36%; right: -18%; top: 14%; opacity: .8; animation: gva-drift2 11s ease-in-out infinite alternate; }
.gva-cloud--3 { width: 46%; height: 26%; left: 26%; bottom: -6%; opacity: .7; animation: gva-drift3 13s ease-in-out infinite alternate; }
.gva-sphere__sheen { position: absolute; inset: 6% 18% auto; height: 34%; border-radius: 50%; background: linear-gradient(to bottom, rgba(255, 255, 255, .45), transparent); filter: blur(4px); }
.gva-sphere.is-listening .gva-cloud { animation-duration: 3.2s, 3.2s; }
.gva-sphere.is-listening .gva-cloud--1 { opacity: calc(.7 + var(--gva-level) * .6); }
.gva-sphere.is-listening .gva-sphere__body { animation-duration: 2.4s, 10s; }
.gva-sphere.is-thinking .gva-sphere__body { animation: gva-turn 3.2s linear infinite, gva-think 1.6s ease-in-out infinite; }
.gva-sphere.is-thinking .gva-sphere__halo { opacity: calc(var(--gva-glow) * .9); animation: gva-halo 1.6s ease-in-out infinite; }
.gva-sphere.is-speaking .gva-sphere__body { animation: gva-talk .5s ease-in-out infinite alternate, gva-turn 14s linear infinite; }
.gva-sphere.is-speaking .gva-sphere__halo { opacity: var(--gva-glow); animation: gva-halo .5s ease-in-out infinite alternate; }
.gva-sphere.is-muted { filter: grayscale(.9) brightness(.85); opacity: .55; }
.gva-sphere.is-error .gva-sphere__body { animation: gva-shake .4s ease-in-out 1, gva-breath 4.5s ease-in-out infinite; filter: saturate(.8); }
.gva[data-theme='light'] .gva-sphere__halo { filter: blur(20px); }

.gva-caption { margin: 0; min-height: 1.6em; max-width: min(34rem, 92vw); text-align: center; color: var(--gva-muted); font-size: .95rem; line-height: 1.6; }
.gva-caption.is-live { color: var(--gva-fg); font-size: 1.12rem; font-weight: 600; }
.gva-donebtn {
  display: inline-flex; align-items: center; gap: .45rem; min-height: 2.9rem; padding: 0 1.7rem; border: 0; border-radius: 999px; cursor: pointer;
  font: inherit; font-size: 1rem; font-weight: 700; color: #fff; background: linear-gradient(135deg, var(--b1), var(--b2));
  box-shadow: 0 12px 30px -12px color-mix(in srgb, var(--b1) 90%, transparent), inset 0 1px 0 rgba(255, 255, 255, .25); transition: transform .12s, filter .15s;
}
.gva-donebtn:hover { filter: brightness(1.07); }
.gva-donebtn:active { transform: scale(.95); }

/* slim bottom bar */
.gva-bar {
  display: flex; align-items: center; gap: .3rem; width: min(40rem, calc(100% - 1.5rem)); box-sizing: border-box; margin: 0 auto calc(.75rem + env(safe-area-inset-bottom, 0px));
  padding: .3rem; border-radius: 999px; background: var(--gva-surface); border: 1px solid var(--gva-line);
  transition: border-color .2s, box-shadow .2s;
}
.gva-bar:focus-within { border-color: color-mix(in srgb, var(--b1) 45%, transparent); box-shadow: 0 0 0 4px color-mix(in srgb, var(--b1) 12%, transparent); }
.gva-bar input { flex: 1; min-width: 0; border: 0 !important; background: transparent !important; box-shadow: none !important; border-radius: 0; color: var(--gva-fg); font: inherit; font-size: 1rem; outline: none; padding: .45rem .35rem; }
.gva-bar input::placeholder { color: var(--gva-muted); }
.gva-barbtn { flex: none; width: 2.5rem; height: 2.5rem; border-radius: 999px; border: 0; display: grid; place-items: center; cursor: pointer; color: var(--gva-fg); background: var(--gva-surface-2); transition: background .15s, transform .12s, color .15s; }
.gva-barbtn .gva-ic { width: 1.15rem; height: 1.15rem; }
.gva-barbtn:hover { background: color-mix(in srgb, var(--gva-surface-2) 70%, var(--gva-fg) 8%); }
.gva-barbtn:active { transform: scale(.92); }
.gva-barbtn.is-on .gva-ic { transform: rotate(45deg); }
.gva-barbtn .gva-ic { transition: transform .2s; }
.gva-barbtn.is-muted { background: color-mix(in srgb, var(--b1) 16%, transparent); color: var(--b1); }
.gva[data-theme='dark'] .gva-barbtn.is-muted { color: var(--b2); }
.gva-barbtn--send { background: linear-gradient(135deg, var(--b1), var(--b2)); color: #fff; }
.gva-barbtn--close { background: transparent; color: var(--gva-muted); }

/* floating launcher: mini brand orb */
.gva-orb { overflow: hidden; background: linear-gradient(160deg, var(--b3), var(--b1) 55%, #9d1640); box-shadow: 0 14px 34px -10px color-mix(in srgb, var(--b1) 80%, transparent); }
.gva-orb .gva-cloud { filter: blur(4px); opacity: .55; }
.gva-orb.is-listening { background: linear-gradient(160deg, var(--b-warm), var(--b1)); }
.gva-orb.is-listening .gva-orb__ring { box-shadow: 0 0 0 calc(var(--gva-level) * 14px) color-mix(in srgb, var(--b1) 25%, transparent); }

/* transitions */
.gva-fade-enter-active, .gva-fade-leave-active { transition: opacity .2s ease; }
.gva-fade-enter-from, .gva-fade-leave-to { opacity: 0; }
.gva-sheet-enter-active, .gva-sheet-leave-active { transition: opacity .2s ease, transform .28s cubic-bezier(.2, .9, .3, 1.1); }
.gva-sheet-enter-from, .gva-sheet-leave-to { opacity: 0; transform: translateY(14px) scale(.98); }
.gva-bubble-enter-active { transition: opacity .25s ease, transform .3s cubic-bezier(.2, .9, .3, 1.2); }
.gva-bubble-enter-from { opacity: 0; transform: translateY(10px) scale(.97); }
.gva-panel.gva-pop-enter-from, .gva-panel.gva-pop-leave-to { opacity: 0; transform: none; }

@keyframes gva-breath { 0%, 100% { scale: 1; } 50% { scale: 1.03; } }
@keyframes gva-turn { to { rotate: 360deg; } }
@keyframes gva-think { 0%, 100% { scale: .96; filter: hue-rotate(0deg); } 50% { scale: 1.02; filter: hue-rotate(18deg); } }
@keyframes gva-talk { from { scale: .98; } to { scale: 1.06; } }
@keyframes gva-halo { 0%, 100% { scale: 1; } 50% { scale: 1.12; } }
@keyframes gva-shake { 25% { translate: -4px 0; } 75% { translate: 4px 0; } }
@keyframes gva-drift1 { from { translate: 0 0; scale: 1; } to { translate: 26% -18%; scale: 1.15; } }
@keyframes gva-drift2 { from { translate: 0 0; scale: 1; } to { translate: -30% 22%; scale: .9; } }
@keyframes gva-drift3 { from { translate: 0 0; } to { translate: -20% -40%; } }
@keyframes gva-dots { 0%, 100% { opacity: .35; transform: translateY(0); } 50% { opacity: 1; transform: translateY(-3px); } }
@keyframes gva-rise { from { opacity: 0; transform: translateY(12px) scale(.98); } to { opacity: 1; transform: none; } }

@media (max-width: 640px) {
  .gva-msg { max-width: 90%; }
  .gva-body { padding: .4rem .7rem .6rem; }
  .gva-idle .gva-strong { font-size: 1.2rem; }
  .gva-orb { width: 3rem; height: 3rem; }
}
@media (prefers-reduced-motion: reduce) { .gva *, .gva *::before, .gva *::after { animation: none !important; transition: none !important; } }

/* ================= round 10: option cards (minimal) ================= */
.gva-ask { display: flex; flex-direction: column; align-items: stretch; gap: .75rem; width: 100%; max-width: 600px; align-self: center; }
.gva-choices { display: grid; gap: .5rem; grid-template-columns: 1fr; }
.gva-choices.is-two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.gva-choices.is-three { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.gva-choices.is-list { grid-template-columns: repeat(2, minmax(0, 1fr)); max-height: 46vh; overflow-y: auto; padding: 2px; }
.gva-opt {
  position: relative; display: flex; align-items: center; gap: .7rem; text-align: start; min-height: 56px; padding: .75rem .9rem;
  border-radius: .85rem; cursor: pointer; font: inherit; color: var(--gva-fg); background: transparent;
  border: 1px solid var(--gva-line); box-shadow: none;
  transition: border-color .15s, background-color .15s, transform .12s; -webkit-tap-highlight-color: transparent; touch-action: manipulation;
}
.gva-opt:hover:not(:disabled) { border-color: color-mix(in srgb, var(--gva-fg) 22%, transparent); background: color-mix(in srgb, var(--gva-fg) 3%, transparent); }
.gva-opt:active:not(:disabled) { transform: scale(.985); }
.gva-opt:focus-visible { outline: 2px solid color-mix(in srgb, var(--b1) 55%, transparent); outline-offset: 2px; }
.gva-opt:disabled:not(.is-picked) { opacity: .45; cursor: default; }
.gva-opt__num { flex: none; min-width: 1.35rem; height: 1.35rem; display: grid; place-items: center; font-size: .7rem; font-weight: 600; color: var(--gva-muted); border: 1px solid var(--gva-line); border-radius: .4rem; font-variant-numeric: tabular-nums; }
.gva-opt__thumb { flex: none; width: 2.25rem; height: 2.25rem; border-radius: .55rem; overflow: hidden; display: none; place-items: center; color: var(--gva-muted); }
.gva-opt.has-thumb .gva-opt__thumb, .gva-opt.has-icon .gva-opt__thumb { display: grid; }
.gva-opt.has-icon:not(.has-thumb) .gva-opt__thumb { width: 1.25rem; height: 1.25rem; }
.gva-opt__thumb img { width: 100%; height: 100%; object-fit: cover; }
.gva-opt__thumb .gva-ic { width: 1.1rem; height: 1.1rem; }
.gva-opt__thumb > span { display: none; }
.gva-opt__body { flex: 1; display: flex; flex-direction: column; gap: .1rem; min-width: 0; }
.gva-opt__title { font-weight: 600; font-size: .92rem; line-height: 1.45; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow-wrap: anywhere; }
.gva-opt__sub { font-size: .72rem; color: var(--gva-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.gva-opt__price { flex: none; font-size: .8rem; color: var(--gva-muted); font-variant-numeric: tabular-nums; }
.gva-opt__check { position: absolute; inset-inline-end: .55rem; top: .45rem; width: 1rem; height: 1rem; display: grid; place-items: center; color: var(--b1); opacity: 0; transform: scale(.6); transition: opacity .15s, transform .18s; }
.gva-opt__check .gva-ic { width: .85rem; height: .85rem; }
.gva-opt.is-picked { border-color: var(--b1); background: color-mix(in srgb, var(--b1) 6%, transparent); }
.gva-opt.is-picked .gva-opt__num { color: var(--b1); border-color: color-mix(in srgb, var(--b1) 45%, transparent); }
.gva-opt.is-picked .gva-opt__check { opacity: 1; transform: scale(1); }
.gva-opt--ghost { border-style: dashed; color: var(--gva-muted); }
.gva-ask__cancel { align-self: center; border: 0; background: transparent; color: var(--gva-muted); font: inherit; font-size: .8rem; display: inline-flex; align-items: center; gap: .25rem; padding: .3rem .75rem; border-radius: 999px; cursor: pointer; }
.gva-ask__cancel:hover { color: var(--gva-fg); background: color-mix(in srgb, var(--gva-fg) 5%, transparent); }
.gva-ask__cancel .gva-ic { width: .85rem; height: .85rem; }
.gva-opt-enter-active { transition: opacity .22s ease, transform .26s cubic-bezier(.2,.8,.2,1); transition-delay: calc(var(--d, 0) * 25ms); }
.gva-opt-enter-from { opacity: 0; transform: translateY(6px); }
.gva-opt-leave-active { display: none; }
/* customer field */
:deep(.gva-field) { display: grid; gap: .65rem; padding: .85rem; border-radius: .95rem; background: transparent; border: 1px solid var(--gva-line); animation: gva-field-in .25s ease; }
@keyframes gva-field-in { from { opacity: 0; transform: translateY(8px); } }
:deep(.gva-field__box) { display: flex; align-items: center; gap: .5rem; padding: 0 .7rem; min-height: 46px; border-radius: .7rem; background: transparent; border: 1px solid var(--gva-line); transition: border-color .15s, box-shadow .15s; }
:deep(.gva-field__box:focus-within) { border-color: var(--b1); box-shadow: 0 0 0 3px color-mix(in srgb, var(--b1) 12%, transparent); }
:deep(.gva-field__box.is-bad) { border-color: var(--gva-danger); }
:deep(.gva-field__ic) { color: var(--gva-muted); flex: none; width: 1rem; height: 1rem; }
:deep(.gva-field__box input) { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; color: var(--gva-fg); font: inherit; font-size: 1rem; padding: .6rem 0; }
:deep(.gva-field__box input::placeholder) { color: var(--gva-muted); }
:deep(.gva-field__box.is-phone input) { letter-spacing: .06em; font-variant-numeric: tabular-nums; }
:deep(.gva-field__tag) { flex: none; font-size: .7rem; font-weight: 700; padding: .15rem .5rem; border-radius: 999px; color: var(--b1); background: color-mix(in srgb, var(--b1) 12%, transparent); }
:deep(.gva-field__row) { display: flex; align-items: center; gap: .45rem; flex-wrap: wrap; }
:deep(.gva-field__row .gva-btn) { min-height: 42px; }
:deep(.gva-field__hint) { margin-inline-start: auto; display: inline-flex; align-items: center; gap: .25rem; font-size: .76rem; color: var(--gva-muted); }
:deep(.gva-field__hint .gva-ic) { width: .85rem; height: .85rem; color: var(--b1); }
.gva[data-theme='dark'] .gva[data-theme='dark'] .gva-opt__price, .gva[data-theme='dark'] .gva-field__tag { color: #ff8aa6; background: rgba(227, 38, 82, .18); }

/* candidates inside the confirm card */
.gva-chips--cands .gva-chip { border-radius: .8rem; padding: .45rem .8rem; font-weight: 600; }
@media (max-width: 640px) {
  .gva-panel { width: calc(100vw - 2rem); }
  .gva-card.gva-msg { max-width: 100%; padding-inline: .7rem; }
  .gva-line__main { flex-wrap: wrap; }
  .gva-line__name { flex-basis: calc(100% - 3rem); }
  .gva-chips--cands { width: 100%; }
  .gva-chips--cands .gva-chip { display: flex; flex: 1 1 calc(50% - .35rem); justify-content: center; text-align: center; }
  .gva-choices.is-three, .gva-choices.is-two { grid-template-columns: 1fr; }
  .gva-choices.is-list { grid-template-columns: 1fr; }
  :deep(.gva-field__hint) { width: 100%; margin: 0; justify-content: center; }
  :deep(.gva-field__row .gva-btn) { flex: 1; justify-content: center; }
}

/* ================= round 10: scrollbars (voice assistant only) ================= */
.gva { --gva-sb: color-mix(in srgb, var(--b1, #e32652) 34%, transparent); --gva-sb-hover: color-mix(in srgb, var(--b1, #e32652) 62%, transparent); }
.gva[data-theme='dark'] { --gva-sb: color-mix(in srgb, #ff6b8f 30%, transparent); --gva-sb-hover: color-mix(in srgb, #ff6b8f 58%, transparent); }
.gva * { scrollbar-width: thin; scrollbar-color: transparent transparent; transition-property: scrollbar-color; }
.gva *:hover, .gva *:focus-within { scrollbar-color: var(--gva-sb) transparent; }
.gva *::-webkit-scrollbar { width: 6px; height: 6px; background: transparent; }
.gva *::-webkit-scrollbar-track, .gva *::-webkit-scrollbar-corner { background: transparent; }
.gva *::-webkit-scrollbar-thumb { background: transparent; border-radius: 999px; border: 1px solid transparent; background-clip: padding-box; }
.gva *:hover::-webkit-scrollbar-thumb, .gva *:focus-within::-webkit-scrollbar-thumb { background-color: var(--gva-sb); }
.gva *::-webkit-scrollbar-thumb:hover { background-color: var(--gva-sb-hover); }
.gva *::-webkit-scrollbar-button { display: none; height: 0; width: 0; }
/* ================= customer field (manual-order style) ================= */
:deep(.gva-field__grid) { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .5rem; }
:deep(.gva-field__label) { display: block; font-size: .74rem; font-weight: 700; color: var(--gva-muted); margin: 0 .2rem .25rem; }
:deep(.gva-field__wrap) { position: relative; }
:deep(.gva-sug) { position: absolute; z-index: 40; bottom: calc(100% + 6px); inset-inline: 0; margin: 0; padding: .3rem; list-style: none; max-height: 13rem; overflow-y: auto;
  border-radius: .9rem; background: var(--gva-surface, var(--gva-bg)); border: 1px solid var(--gva-line); box-shadow: 0 -8px 24px -16px rgba(0,0,0,.35);
  backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px); }
.gva[data-theme='dark'] :deep(.gva-sug) { background: #1d1d26; }
:deep(.gva-sug__item) { display: flex; align-items: center; gap: .5rem; padding: .5rem .55rem; border-radius: .65rem; cursor: pointer; }
:deep(.gva-sug__item.is-active), :deep(.gva-sug__item:hover) { background: color-mix(in srgb, var(--b1) 10%, transparent); }
:deep(.gva-sug__av) { width: 1.7rem; height: 1.7rem; border-radius: 999px; display: grid; place-items: center; flex: none; font-weight: 600; font-size: .78rem; color: var(--gva-muted); border: 1px solid var(--gva-line); }
:deep(.gva-sug__item strong) { flex: 1; min-width: 0; font-size: .86rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
:deep(.gva-sug__pts) { font-size: .68rem; font-weight: 700; color: var(--b1); background: color-mix(in srgb, var(--b1) 10%, transparent); padding: .08rem .4rem; border-radius: 999px; }
:deep(.gva-sug__phone) { font-size: .78rem; color: var(--gva-muted); font-variant-numeric: tabular-nums; }
:deep(.gva-sug-enter-active), :deep(.gva-sug-leave-active) { transition: opacity .16s, transform .18s cubic-bezier(.2,.8,.2,1); }
:deep(.gva-sug-enter-from), :deep(.gva-sug-leave-to) { opacity: 0; transform: translateY(6px); }
@media (max-width: 640px) { .gva-field__grid { grid-template-columns: 1fr; } }

/* shared rules for the VoiceCustomerField child */
.gva-field :deep(.gva-ic) { width: 1.1em; height: 1.1em; flex: none; }
.gva-field :deep(.gva-btn) { display: inline-flex; align-items: center; gap: .35rem; border: 1px solid var(--gva-line); background: var(--gva-bg); color: var(--gva-fg); font: inherit; font-size: .85rem; font-weight: 600; padding: .45rem .9rem; border-radius: .8rem; cursor: pointer; transition: transform .12s, filter .12s; }
.gva-field :deep(.gva-btn:hover:not(:disabled)) { filter: brightness(.97); }
.gva-field :deep(.gva-btn:active:not(:disabled)) { transform: scale(.97); }
.gva-field :deep(.gva-btn:disabled) { opacity: .55; cursor: default; }
.gva-field :deep(.gva-btn--primary) { background: linear-gradient(90deg, var(--gva-accent), color-mix(in srgb, var(--gva-accent) 70%, var(--gva-accent-2))); color: #fff; border-color: transparent; }
.gva-field :deep(.gva-btn--danger) { background: var(--gva-danger); }
.gva-field :deep(.gva-btn--ghost) { background: transparent; border-color: transparent; color: var(--gva-muted); }
.gva-field :deep(.gva-spin) { animation: gva-spin 1s linear infinite; }
.gva-field :deep(.gva-btn) { border-radius: 999px; background: var(--gva-bg); padding: .5rem 1.1rem; transition: transform .12s, box-shadow .2s, filter .15s; }
.gva-field :deep(.gva-btn--primary) { background: linear-gradient(135deg, var(--b1), var(--b2)); color: #fff; border-color: transparent; box-shadow: 0 8px 22px -10px color-mix(in srgb, var(--b1) 80%, transparent); }
.gva-field :deep(.gva-btn--primary:hover:not(:disabled)) { filter: brightness(1.06); box-shadow: 0 10px 28px -10px color-mix(in srgb, var(--b1) 90%, transparent); }
.gva-field :deep(.gva-btn--danger) { background: linear-gradient(135deg, #b91c3c, var(--b1)); }

/* ================= round 12: smart confirm + manual-step orb ================= */
.gva-stage { transition: transform .45s cubic-bezier(.2,.8,.2,1), opacity .35s ease, filter .35s ease; }
.gva-stage.is-manual { transform: translateY(46px) scale(.58); opacity: .5; filter: grayscale(.7); pointer-events: none; }
.gva-stage.is-manual .gva-caption, .gva-stage.is-manual .gva-donebtn { opacity: 0; }
.gva-manual-tag { order: -1; margin: 0 0 .4rem; display: inline-flex; align-items: center; gap: .35rem; font-size: 1.3rem; color: var(--gva-muted); white-space: nowrap; }
.gva-manual-tag .gva-ic { width: 1.4rem; height: 1.4rem; }
.gva-card.is-compact { cursor: pointer; }
.gva-card.is-compact .gva-group, .gva-card.is-compact .gva-chips:not(.gva-chips--cands) { display: none; }
.gva-card.is-conf-high:not(.is-compact) { }
.gva-commit { display: grid; gap: .35rem; margin: 0 0 .55rem; }
.gva-commit__bar { display: block; height: 3px; border-radius: 999px; background: var(--gva-line); overflow: hidden; }
.gva-commit__bar span { display: block; height: 100%; background: var(--b1); transform-origin: right center; transition: transform .1s linear; }
.gva-commit__txt { font-size: .74rem; color: var(--gva-muted); }
@media (prefers-reduced-motion: reduce) { .gva-stage { transition: none; } .gva-stage.is-manual { transform: none; } .gva-commit__bar span { transition: none; } }

/* Production assistant: a compact glass sheet over the active screen. */
.gva-backdrop {
  position: fixed;
  inset: 0;
  z-index: 0;
  background: rgba(8, 8, 12, .42);
  backdrop-filter: blur(6px) saturate(.82);
  -webkit-backdrop-filter: blur(6px) saturate(.82);
}
.gva-panel {
  position: fixed;
  z-index: 1;
  inset: auto auto max(12px, env(safe-area-inset-bottom, 0px)) 50%;
  width: min(28rem, calc(100vw - 20px));
  height: min(78dvh, 44rem);
  min-height: min(24rem, 78dvh, calc(100dvh - 48px));
  max-height: min(78dvh, 44rem);
  padding: 0;
  border: 1px solid rgba(255, 255, 255, .36);
  border-radius: 1.6rem;
  box-shadow: 0 28px 90px -24px rgba(0, 0, 0, .5), 0 2px 12px rgba(0, 0, 0, .12);
  transform: translateX(-50%);
  transform-origin: bottom center;
  background: linear-gradient(145deg, rgba(255, 255, 255, .76), rgba(250, 247, 247, .62)) !important;
  backdrop-filter: blur(30px) saturate(1.38);
  -webkit-backdrop-filter: blur(30px) saturate(1.38);
}
.gva[data-theme='dark'] .gva-panel {
  border-color: rgba(255, 255, 255, .14);
  background: linear-gradient(145deg, rgba(39, 36, 40, .86), rgba(24, 22, 26, .78)) !important;
}
.gva-panel .gva-aura {
  background:
    radial-gradient(52% 40% at 50% 78%, rgba(227, 38, 82, .10), transparent 74%),
    radial-gradient(38% 30% at 64% 58%, rgba(250, 127, 40, .07), transparent 72%);
}
.gva-head__actions {
  display: flex;
  align-items: center;
  gap: .45rem;
}
.gva-closebtn {
  border: 1px solid var(--gva-line);
  background: var(--gva-surface);
}
.gva-backdrop.gva-scrim-enter-active,
.gva-backdrop.gva-scrim-leave-active {
  transition: opacity .22s ease;
}
.gva-backdrop.gva-scrim-enter-from,
.gva-backdrop.gva-scrim-leave-to {
  opacity: 0;
}
.gva-panel.gva-pop-enter-active,
.gva-panel.gva-pop-leave-active {
  transition: opacity .2s ease, transform .26s cubic-bezier(.2, .85, .25, 1);
}
.gva-panel.gva-pop-enter-from,
.gva-panel.gva-pop-leave-to {
  opacity: 0;
  transform: translate(-50%, 14px) scale(.97);
}
@media (max-width: 640px) {
  .gva-panel {
    width: calc(100vw - 16px);
    height: min(78dvh, 44rem);
    max-height: min(78dvh, 44rem);
    border-radius: 1.4rem;
  }
}
</style>
