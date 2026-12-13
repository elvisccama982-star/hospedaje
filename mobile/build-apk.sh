#!/usr/bin/env bash
# Genera el APK de Android de Hospedaje Pro en local (sin EAS).
# Uso: bash build-apk.sh   (desde la carpeta mobile/)
#
# En Windows, las bibliotecas nativas (C++) superan el límite de 260 caracteres
# de ruta si se compilan desde C:\xampp\htdocs\saas_hospedaje\mobile. Por eso
# el proyecto se copia a una carpeta corta (BUILD_DIR, por defecto C:\hpb),
# se compila ahí y el APK se copia de vuelta a public/downloads.
set -euo pipefail

export JAVA_HOME="${JAVA_HOME:-/c/Program Files/Android/Android Studio/jbr}"
export ANDROID_HOME="${ANDROID_HOME:-$LOCALAPPDATA/Android/Sdk}"
export PATH="$JAVA_HOME/bin:$ANDROID_HOME/platform-tools:$PATH"
BUILD_DIR="${BUILD_DIR:-/c/hpb}"
# Procesadores de los teléfonos Android reales (sin emuladores x86).
ARQUITECTURAS="${ARQUITECTURAS:-arm64-v8a,armeabi-v7a}"

ORIGEN="$(cd "$(dirname "$0")" && pwd)"
DESTINO_APK="$ORIGEN/../public/downloads/hospedaje-pro.apk"

echo "==> Copiando el proyecto a $BUILD_DIR"
mkdir -p "$BUILD_DIR"
# Copia todo menos lo generado; node_modules se reutiliza si ya existe.
(cd "$ORIGEN" && tar --exclude=./android --exclude=./.expo --exclude=./node_modules -cf - .) | (cd "$BUILD_DIR" && tar -xf -)
if [ ! -d "$BUILD_DIR/node_modules" ] || [ "$ORIGEN/package-lock.json" -nt "$BUILD_DIR/node_modules" ]; then
  echo "==> Copiando node_modules (solo la primera vez o si cambian las dependencias)"
  rm -rf "$BUILD_DIR/node_modules"
  (cd "$ORIGEN" && tar -cf - node_modules) | (cd "$BUILD_DIR" && tar -xf -)
  touch "$BUILD_DIR/node_modules"
fi

cd "$BUILD_DIR"
# Borra intermedios de C++ de compilaciones anteriores (pueden apuntar a otra versión de CMake).
find node_modules -type d -name .cxx -prune -exec rm -rf {} + 2>/dev/null || true

echo "==> Generando proyecto nativo de Android (prebuild)"
CI=1 npx expo prebuild --platform android --clean

# CMake 3.22.1 (el del SDK por defecto) trae un ninja que no admite rutas largas
# en Windows. Si CMake 3.31.6 está instalado, se usa para todos los módulos.
CMAKE_NUEVO="$ANDROID_HOME/cmake/3.31.6"
if [ -x "$CMAKE_NUEVO/bin/cmake.exe" ]; then
  echo "cmake.dir=$(cygpath -m "$CMAKE_NUEVO")" >> android/local.properties
  echo "==> Usando CMake 3.31.6"
else
  echo "AVISO: falta CMake 3.31.6 en el SDK de Android. Instálalo desde Android Studio:"
  echo "       Settings > Languages & Frameworks > Android SDK > SDK Tools > CMake (marca 'Show Package Details' y elige 3.31.6)."
  exit 2
fi

echo "==> Compilando APK de release"
cd android
./gradlew assembleRelease --no-daemon -PreactNativeArchitectures="$ARQUITECTURAS"

mkdir -p "$(dirname "$DESTINO_APK")"
cp app/build/outputs/apk/release/app-release.apk "$DESTINO_APK"
echo "==> Listo: public/downloads/hospedaje-pro.apk ($(du -h "$DESTINO_APK" | cut -f1))"
