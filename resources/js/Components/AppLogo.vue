<template>
    <!--
        The ProperLy logo from public/images/brand. Set its size with a height
        class where it's used, e.g. <AppLogo class="h-10" />; the width follows.

        Two versions, and CSS shows one: the navy logo on light backgrounds,
        the white one in dark mode (dark: classes follow the system setting),
        where every background behind the logo is dark. The hidden image is
        display: none, so screen readers only announce the visible one.
    -->
    <span class="inline-flex shrink-0">
        <img
            src="/images/brand/properly-horizontal.svg"
            alt="ProperLy"
            width="1252"
            height="400"
            class="h-full w-auto dark:hidden"
        />
        <img
            src="/images/brand/properly-horizontal-white.svg"
            alt="ProperLy"
            width="1252"
            height="400"
            class="hidden h-full w-auto dark:block"
        />
    </span>
</template>
