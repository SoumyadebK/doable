<?php
/**
 * Brand colors for Tailwind (shared by public pages and the admin panel).
 * The "emerald" and "teal" scales are remapped to the DOable LOGO GREEN (#39B54A)
 * so every green on the site matches the logo. Change the hex values here to
 * re-theme the whole site in one place.
 */
?>
<script>
  tailwind.config = {
    theme: {
      extend: {
        colors: {
          brand:'#39B54A', act:'#1F7A35', acth:'#186A2D', mint:'#EEF8F0', ink:'#0B1510', muted:'#55655B', line:'#E3EAE5', surf:'#F6F9F7',
          emerald: { 50:'#f0faf1',100:'#dcf2df',200:'#bae5c0',300:'#8bd496',400:'#5cc26b',500:'#39b54a',600:'#1F7A35',700:'#237a2f',800:'#1d6128',900:'#184f22' },
          teal:    { 50:'#f0faf1',100:'#dcf2df',200:'#bae5c0',300:'#8bd496',400:'#5cc26b',500:'#39b54a',600:'#1F7A35',700:'#237a2f',800:'#1d6128',900:'#184f22' }
        },
        fontFamily: { display: ['Inter Tight','Inter','sans-serif'], sans: ['Inter','system-ui','-apple-system','Segoe UI','Roboto','sans-serif'] }
      }
    }
  }
</script>
