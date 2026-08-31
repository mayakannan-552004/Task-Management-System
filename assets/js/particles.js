/**
 * Fast 3D Hyper-Speed Data Stream Background
 * Sense of movement and "running" energy
 */
(function () {
  const container = document.getElementById('particles');
  if (!container) return;

  const canvas = document.createElement('canvas');
  canvas.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;display:block;';
  container.appendChild(canvas);

  const ctx = canvas.getContext('2d');
  let w, h;
  const stars = [];
  const starCount = 350;
  const speed = 18; // FAST movement for "running" feel

  function resize() {
    w = canvas.width = container.offsetWidth || window.innerWidth;
    h = canvas.height = container.offsetHeight || window.innerHeight;
    initStars();
  }

  function initStars() {
    stars.length = 0;
    for (let i = 0; i < starCount; i++) {
      stars.push({
        x: (Math.random() - 0.5) * 3000,
        y: (Math.random() - 0.5) * 3000,
        z: Math.random() * 3000,
        pz: 0,
        color: Math.random() > 0.5 ? '#38bdf8' : '#818cf8',
        size: Math.random() * 2 + 1
      });
    }
  }

  function draw() {
    // Clear with a trail effect for motion blur
    ctx.fillStyle = 'rgba(15, 23, 42, 0.15)'; 
    ctx.fillRect(0, 0, w, h);

    for (let i = 0; i < stars.length; i++) {
      const s = stars[i];
      
      // Store previous Z for tail / speed effect
      s.pz = s.z;
      s.z -= speed;

      // Reset if out of view
      if (s.z <= 0) {
        s.z = 3000;
        s.pz = s.z;
        s.x = (Math.random() - 0.5) * 3000;
        s.y = (Math.random() - 0.5) * 3000;
      }

      // Projection
      const sx = (s.x / s.z) * 1000 + w / 2;
      const sy = (s.y / s.z) * 1000 + h / 2;
      
      const px = (s.x / s.pz) * 1000 + w / 2;
      const py = (s.y / s.pz) * 1000 + h / 2;

      // Skip if off screen
      if (sx < 0 || sx > w || sy < 0 || sy > h) continue;

      // Draw Star / Data Point
      const opacity = 1 - s.z / 3000;
      ctx.beginPath();
      ctx.strokeStyle = s.color;
      ctx.lineWidth = s.size * opacity;
      ctx.lineCap = 'round';
      ctx.moveTo(px, py);
      ctx.lineTo(sx, sy);
      ctx.stroke();

      // Add a small glow at the leading edge
      if (opacity > 0.6) {
        ctx.fillStyle = s.color;
        ctx.beginPath();
        ctx.arc(sx, sy, s.size * 0.8, 0, Math.PI * 2);
        ctx.fill();
      }
    }

    requestAnimationFrame(draw);
  }

  window.addEventListener('resize', resize);
  resize();
  draw();
})();
