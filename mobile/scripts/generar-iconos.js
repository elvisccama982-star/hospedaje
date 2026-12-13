/**
 * Genera los íconos de la app (edificio blanco sobre degradado verde) sin
 * dependencias externas, usando pngjs (incluido con Expo).
 * Uso: node scripts/generar-iconos.js
 */
const fs = require('fs');
const path = require('path');
const { PNG } = require('pngjs');

const ASSETS = path.join(__dirname, '..', 'assets');
const VERDE_A = [0x13, 0x76, 0x5a];
const VERDE_B = [0x0a, 0x44, 0x33];

// Logo en un espacio de 100x100: dos torres con ventanas y puerta.
const rrect = (x0, y0, x1, y1, r) => (x, y) => {
  if (x < x0 || x > x1 || y < y0 || y > y1) return false;
  const cx = Math.min(Math.max(x, x0 + r), x1 - r);
  const cy = Math.min(Math.max(y, y0 + r), y1 - r);
  return (x - cx) ** 2 + (y - cy) ** 2 <= r * r;
};
const torres = [rrect(20, 14, 58, 88, 5), rrect(54, 38, 82, 88, 5), rrect(20, 70, 82, 88, 5)];
const huecos = [];
for (let fila = 0; fila < 4; fila++) {
  for (let col = 0; col < 2; col++) {
    const x = 28 + col * 15, y = 23 + fila * 13;
    huecos.push(rrect(x, y, x + 8, y + 7, 1.6));
  }
}
for (let fila = 0; fila < 3; fila++) {
  const y = 47 + fila * 12;
  huecos.push(rrect(64, y, 72, y + 6.5, 1.6));
}
huecos.push(rrect(33, 73, 45, 88.5, 2));
const enLogo = (x, y) => torres.some((f) => f(x, y)) && !huecos.some((f) => f(x, y));

/**
 * Dibuja una imagen.
 * @param size lado en píxeles
 * @param fondo 'degradado' | 'transparente'
 * @param escala fracción del lado que ocupa el logo
 */
function dibujar(size, fondo, escala, archivo) {
  const png = new PNG({ width: size, height: size });
  const lado = size * escala;
  const off = (size - lado) / 2;
  const SS = 3; // supermuestreo para bordes suaves
  for (let py = 0; py < size; py++) {
    for (let px = 0; px < size; px++) {
      let cubre = 0;
      for (let sy = 0; sy < SS; sy++) {
        for (let sx = 0; sx < SS; sx++) {
          const x = ((px + (sx + 0.5) / SS - off) / lado) * 100;
          const y = ((py + (sy + 0.5) / SS - off) / lado) * 100;
          if (enLogo(x, y)) cubre++;
        }
      }
      const a = cubre / (SS * SS);
      const i = (py * size + px) * 4;
      if (fondo === 'degradado') {
        const t = (px + py) / (2 * size);
        for (let c = 0; c < 3; c++) {
          const base = VERDE_A[c] + (VERDE_B[c] - VERDE_A[c]) * t;
          png.data[i + c] = Math.round(base + (255 - base) * a);
        }
        png.data[i + 3] = 255;
      } else {
        png.data[i] = png.data[i + 1] = png.data[i + 2] = 255;
        png.data[i + 3] = Math.round(255 * a);
      }
    }
  }
  fs.writeFileSync(path.join(ASSETS, archivo), PNG.sync.write(png));
  console.log('ok', archivo, size + 'px');
}

dibujar(1024, 'degradado', 0.62, 'icon.png');
dibujar(1024, 'transparente', 0.42, 'android-icon-foreground.png'); // zona segura del ícono adaptable
dibujar(1024, 'degradado', 0, 'android-icon-background.png');
dibujar(1024, 'transparente', 0.42, 'android-icon-monochrome.png');
dibujar(512, 'transparente', 0.9, 'splash-icon.png');
dibujar(48, 'degradado', 0.66, 'favicon.png');
