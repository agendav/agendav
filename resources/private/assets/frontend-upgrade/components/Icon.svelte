<!--
  An icon of Font Awesome 7 Free as inline SVG
  <Icon icon={faLock} />
-->
<script>
  /** @type {{ icon: object, class?: string }} */
  let { icon, class: className = '' } = $props();

  let [width, height, , , path] = $derived(icon.icon);
</script>

<svg class="icon {className}" viewBox="0 0 {width} {height}" aria-hidden="true" focusable="false"><path fill="currentColor" d={path} /></svg>
