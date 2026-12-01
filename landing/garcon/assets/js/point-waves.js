const particleVertex = `
  attribute float scale;
  uniform float uTime;

  void main() {
    vec3 p = position;
    float s = scale;

    p.y += (sin(p.x + uTime) * 0.5) + (cos(p.y + uTime) * 0.1) * 2.0;
    p.x += (sin(p.y + uTime) * 0.5);
    s += (sin(p.x + uTime) * 0.5) + (cos(p.y + uTime) * 0.1) * 2.0;

    vec4 mvPosition = modelViewMatrix * vec4(p, 1.0);
    gl_PointSize = s * 15.0 * (1.0 / -mvPosition.z);
    gl_Position = projectionMatrix * mvPosition;
  }
`;

const particleFragment = `
  uniform vec3 uColor;

  void main() {
    gl_FragColor = vec4(uColor, 0.5);
  }
`;

function getThemePrimaryRgb() {
  const raw = getComputedStyle(document.documentElement)
    .getPropertyValue('--at-theme-primary')
    .trim() || '#F0460E';
  const hex = raw.replace('#', '');
  if (hex.length === 6) {
    return [
      parseInt(hex.slice(0, 2), 16) / 255,
      parseInt(hex.slice(2, 4), 16) / 255,
      parseInt(hex.slice(4, 6), 16) / 255,
    ];
  }
  return [240 / 255, 70 / 255, 14 / 255];
}

class PointWaves {
  constructor(canvas) {
    this.config = {
      canvas: canvas,
      container: canvas.parentElement,
      winWidth: 1,
      winHeight: 1,
      aspectRatio: 1,
      mouse: new THREE.Vector2(-10, -10),
    };

    this.onResize = this.onResize.bind(this);
    this.onMouseMove = this.onMouseMove.bind(this);
    this.animate = this.animate.bind(this);

    this.updateSize();
    this.initCamera();
    this.initScene();
    this.initRenderer();
    this.initParticles();
    this.bindEvents();
    this.animate();
  }

  updateSize() {
    const rect = this.config.container.getBoundingClientRect();
    this.config.winWidth = Math.max(1, Math.floor(rect.width));
    this.config.winHeight = Math.max(1, Math.floor(rect.height));
    this.config.aspectRatio = this.config.winWidth / this.config.winHeight;
  }

  bindEvents() {
    window.addEventListener('resize', this.onResize);
    this.config.container.addEventListener('mousemove', this.onMouseMove, false);

    if (typeof ResizeObserver !== 'undefined') {
      this.resizeObserver = new ResizeObserver(() => this.onResize());
      this.resizeObserver.observe(this.config.container);
    }
  }

  initCamera() {
    this.camera = new THREE.PerspectiveCamera(75, this.config.aspectRatio, 0.01, 1000);
    this.camera.position.set(0, 6, 5);
  }

  initScene() {
    this.scene = new THREE.Scene();
  }

  initRenderer() {
    this.renderer = new THREE.WebGLRenderer({
      canvas: this.config.canvas,
      antialias: true,
      alpha: true,
    });
    this.renderer.setClearColor(0x000000, 0);
    this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    this.renderer.setSize(this.config.winWidth, this.config.winHeight, false);
  }

  initParticles() {
    const gap = 0.3;
    const amountX = 200;
    const amountY = 200;
    const particleNum = amountX * amountY;
    const particlePositions = new Float32Array(particleNum * 3);
    const particleScales = new Float32Array(particleNum);
    let i = 0;
    let j = 0;

    for (let ix = 0; ix < amountX; ix++) {
      for (let iy = 0; iy < amountY; iy++) {
        particlePositions[i] = ix * gap - (amountX * gap) / 2;
        particlePositions[i + 1] = 0;
        particlePositions[i + 2] = iy * gap - (amountX * gap) / 2;
        particleScales[j] = 1;
        i += 3;
        j++;
      }
    }

    this.particleGeometry = new THREE.BufferGeometry();
    this.particleGeometry.setAttribute('position', new THREE.BufferAttribute(particlePositions, 3));
    this.particleGeometry.setAttribute('scale', new THREE.BufferAttribute(particleScales, 1));

    const primary = getThemePrimaryRgb();
    this.particleMaterial = new THREE.ShaderMaterial({
      transparent: true,
      vertexShader: particleVertex,
      fragmentShader: particleFragment,
      uniforms: {
        uTime: { type: 'f', value: 0 },
        uColor: { value: new THREE.Vector3(primary[0], primary[1], primary[2]) },
      },
    });

    this.particles = new THREE.Points(this.particleGeometry, this.particleMaterial);
    this.scene.add(this.particles);
  }

  render() {
    this.camera.lookAt(this.scene.position);
    this.renderer.render(this.scene, this.camera);
  }

  animate() {
    this.particleMaterial.uniforms.uTime.value += 0.05;
    requestAnimationFrame(this.animate);
    this.render();
  }

  onMouseMove(e) {
    const rect = this.config.container.getBoundingClientRect();
    this.config.mouse.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
    this.config.mouse.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
  }

  onResize() {
    this.updateSize();
    this.camera.aspect = this.config.aspectRatio;
    this.camera.updateProjectionMatrix();
    this.renderer.setSize(this.config.winWidth, this.config.winHeight, false);
  }
}

function bootPointWaves() {
  const canvas = document.querySelector('#point-waves');
  if (!canvas || typeof THREE === 'undefined' || canvas.__pointWavesBooted) return;
  canvas.__pointWavesBooted = true;
  new PointWaves(canvas);
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootPointWaves);
} else {
  bootPointWaves();
}
