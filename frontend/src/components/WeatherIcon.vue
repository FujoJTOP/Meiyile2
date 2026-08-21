<template>
  <span class="wx-icon" :class="`wx-${kind}`" role="img" :aria-label="label">
    <!-- 太阳 -->
    <svg
      v-if="kind === 'sun'"
      viewBox="0 0 32 32"
      width="30"
      height="30"
      fill="none"
      stroke="currentColor"
      stroke-width="1.8"
      stroke-linecap="round"
    >
      <circle class="wx-sun-core" cx="16" cy="16" r="5.5"></circle>
      <g class="wx-sun-rays">
        <path
          d="M16 3v3M16 26v3M3 16h3M26 16h3M7.2 7.2l2.1 2.1M22.7 22.7l2.1 2.1M24.8 7.2l-2.1 2.1M9.3 22.7l-2.1 2.1"
        ></path>
      </g>
    </svg>

    <!-- 晴间多云 -->
    <svg
      v-else-if="kind === 'suncloud'"
      viewBox="0 0 32 32"
      width="30"
      height="30"
      fill="none"
      stroke="currentColor"
      stroke-width="1.8"
      stroke-linecap="round"
      stroke-linejoin="round"
    >
      <g class="wx-sun-core">
        <circle cx="20" cy="10" r="4"></circle>
        <path
          d="M20 3v2M20 15v2M13 10h2M25 10h2M15.2 5.2l1.4 1.4M23.4 13.4l1.4 1.4M24.8 5.2l-1.4 1.4M16.6 13.4l-1.4 1.4"
        ></path>
      </g>
      <g class="wx-cloud">
        <path
          d="M8 22h13a4 4 0 0 0 0-8 6 6 0 0 0-11.6-2A4.5 4.5 0 0 0 8 22z"
        ></path>
      </g>
    </svg>

    <!-- 阴 / 多云 -->
    <svg
      v-else-if="kind === 'cloud'"
      viewBox="0 0 32 32"
      width="30"
      height="30"
      fill="none"
      stroke="currentColor"
      stroke-width="1.8"
      stroke-linecap="round"
      stroke-linejoin="round"
    >
      <g class="wx-cloud">
        <path
          d="M9 23h12.5a4 4 0 0 0 .6-7.95 6.5 6.5 0 0 0-12.5-1.6A4.6 4.6 0 0 0 9 23z"
        ></path>
      </g>
      <g class="wx-cloud wx-cloud-back">
        <path d="M5 20h4M23 20h4"></path>
      </g>
    </svg>

    <!-- 雨 -->
    <svg
      v-else-if="kind === 'rain'"
      viewBox="0 0 32 32"
      width="30"
      height="30"
      fill="none"
      stroke="currentColor"
      stroke-width="1.8"
      stroke-linecap="round"
      stroke-linejoin="round"
    >
      <g class="wx-cloud">
        <path
          d="M9 21h12.5a4 4 0 0 0 .6-7.95 6.5 6.5 0 0 0-12.5-1.6A4.6 4.6 0 0 0 9 21z"
        ></path>
      </g>
      <g class="wx-rain">
        <path
          class="wx-drop"
          d="M10 24l-1.6 3M15.5 24l-1.6 3M21 24l-1.6 3"
        ></path>
      </g>
    </svg>

    <!-- 雪 -->
    <svg
      v-else-if="kind === 'snow'"
      viewBox="0 0 32 32"
      width="30"
      height="30"
      fill="none"
      stroke="currentColor"
      stroke-width="1.8"
      stroke-linecap="round"
      stroke-linejoin="round"
    >
      <g class="wx-cloud">
        <path
          d="M9 20h12.5a4 4 0 0 0 .6-7.95 6.5 6.5 0 0 0-12.5-1.6A4.6 4.6 0 0 0 9 20z"
        ></path>
      </g>
      <g class="wx-snow">
        <path
          class="wx-flake"
          d="M10 23l-1.2 2M10 23l1.2 2M10 23v2.4M15 23l-1.2 2M15 23l1.2 2M15 23v2.4M20 23l-1.2 2M20 23l1.2 2M20 23v2.4"
        ></path>
      </g>
    </svg>

    <!-- 雷雨 -->
    <svg
      v-else-if="kind === 'storm'"
      viewBox="0 0 32 32"
      width="30"
      height="30"
      fill="none"
      stroke="currentColor"
      stroke-width="1.8"
      stroke-linecap="round"
      stroke-linejoin="round"
    >
      <g class="wx-cloud">
        <path
          d="M8 20h12.5a4 4 0 0 0 .6-7.95 6.5 6.5 0 0 0-12.5-1.6A4.6 4.6 0 0 0 8 20z"
        ></path>
      </g>
      <path class="wx-bolt" d="M15 22l-2.5 5h4L14 32"></path>
    </svg>

    <!-- 雾 -->
    <svg
      v-else-if="kind === 'fog'"
      viewBox="0 0 32 32"
      width="30"
      height="30"
      fill="none"
      stroke="currentColor"
      stroke-width="1.8"
      stroke-linecap="round"
      stroke-linejoin="round"
    >
      <g class="wx-cloud">
        <path
          d="M9 18h12.5a4 4 0 0 0 .6-7.95 6.5 6.5 0 0 0-12.5-1.6A4.6 4.6 0 0 0 9 18z"
        ></path>
      </g>
      <g class="wx-fog">
        <path d="M6 22h20M6 26h20"></path>
      </g>
    </svg>

    <!-- 季节装饰（天气不可用时） -->
    <svg
      v-else
      viewBox="0 0 32 32"
      width="30"
      height="30"
      fill="none"
      stroke="currentColor"
      stroke-width="1.8"
      stroke-linecap="round"
      stroke-linejoin="round"
    >
      <!-- 春：花苞 -->
      <g v-if="season === 'spring'" class="wx-season">
        <circle cx="16" cy="14" r="3.2"></circle>
        <path
          d="M16 10.8c-1.8 0-2.8-1.4-2.2-3 .8.6 1.4 1.2 2.2 1.4.8-.2 1.4-.8 2.2-1.4.6 1.6-.4 3-2.2 3z"
        ></path>
        <path d="M10 24h12"></path>
      </g>
      <!-- 夏：太阳 -->
      <g v-else-if="season === 'summer'" class="wx-season wx-season-spin">
        <circle cx="16" cy="16" r="5"></circle>
        <path
          d="M16 5v3M16 24v3M5 16h3M24 16h3M8.5 8.5l2 2M21.5 21.5l2 2M23.5 8.5l-2 2M10.5 21.5l-2 2"
        ></path>
      </g>
      <!-- 秋：落叶 -->
      <g v-else-if="season === 'autumn'" class="wx-season wx-season-leaf">
        <path d="M16 8c-4 2-6 5-5.5 8.5C12 21 18 22 23 18c-4-1-7-2-7-6z"></path>
        <path d="M16 8c.8-2.5 2-4 4-4-1.4 1.6-2.4 3.4-3 5"></path>
      </g>
      <!-- 冬：雪花 -->
      <g v-else class="wx-season wx-season-flake">
        <path d="M16 5v22M5 16h22M8 8l16 16M24 8L8 24"></path>
        <circle cx="16" cy="16" r="2.2"></circle>
      </g>
    </svg>
  </span>
</template>

<script>
export default {
  name: "WeatherIcon",
  props: {
    code: { type: Number, default: null },
    season: { type: String, default: "summer" },
    desc: { type: String, default: "" },
  },
  computed: {
    kind() {
      return weatherKind(this.code);
    },
    label() {
      if (this.desc) {
        return this.desc;
      }
      const map = {
        sun: "晴",
        suncloud: "多云",
        cloud: "阴",
        rain: "雨",
        snow: "雪",
        storm: "雷雨",
        fog: "雾",
      };
      return map[this.kind] || "天气";
    },
  },
};

function weatherKind(code) {
  if (code === null || code === undefined) {
    return "season";
  }
  // wttr.in / WMO weather codes
  const SNOW = [
    179, 182, 185, 227, 230, 317, 320, 326, 329, 332, 335, 338, 368, 371, 374,
    377,
  ];
  const STORM = [200, 386, 389, 392, 395];
  const FOG = [143, 248, 260];
  const SUN = [113];
  const PARTLY = [116];
  const OVERCAST = [119, 122];

  if (SUN.includes(code)) return "sun";
  if (PARTLY.includes(code)) return "suncloud";
  if (OVERCAST.includes(code)) return "cloud";
  if (STORM.includes(code)) return "storm";
  if (FOG.includes(code)) return "fog";
  if (SNOW.includes(code)) return "snow";
  // 其余雨类（176/263/266/293...）
  return "rain";
}
</script>
