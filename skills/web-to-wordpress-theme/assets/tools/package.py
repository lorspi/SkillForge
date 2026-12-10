#!/usr/bin/env python3
"""
Genera los paquetes de entrega en dist/:

    dist/<tema>-theme.zip                  el tema, listo para Apariencia → Temas → Subir tema
    dist/<tema>-paquete-desarrollador.zip  el ZIP del tema + LEEME-IMPLEMENTACION.md

    python tools/package.py

Ajuste THEME_DIR y THEME_SLUG. Excluye node_modules, .git y archivos del sistema.
"""
import os
import sys
import zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
THEME_SLUG = '__THEME_SLUG__'
THEME_DIR = os.path.join(ROOT, 'wp-theme', THEME_SLUG)
DIST = os.path.join(ROOT, 'dist')
README = os.path.join(ROOT, 'docs', 'handoff', 'LEEME-IMPLEMENTACION.md')
SKIP_DIRS = {'.git', 'node_modules', '__pycache__'}
SKIP_FILES = {'.DS_Store', 'Thumbs.db', '.gitkeep'}


def theme_zip(target):
    count = 0
    with zipfile.ZipFile(target, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as archive:
        for folder, dirs, files in os.walk(THEME_DIR):
            dirs[:] = sorted(d for d in dirs if d not in SKIP_DIRS)
            for name in sorted(files):
                if name in SKIP_FILES:
                    continue
                path = os.path.join(folder, name)
                # La carpeta raíz del ZIP es el slug del tema: así WordPress lo instala en themes/<slug>.
                arcname = os.path.join(THEME_SLUG, os.path.relpath(path, THEME_DIR)).replace(os.sep, '/')
                archive.write(path, arcname)
                count += 1
    return count


def main():
    os.makedirs(DIST, exist_ok=True)
    theme = os.path.join(DIST, f'{THEME_SLUG}-theme.zip')
    files = theme_zip(theme)
    print(f'{theme} ({files} archivos, {os.path.getsize(theme) / 1048576:.1f} MB)')

    if os.path.exists(README):
        package = os.path.join(DIST, f'{THEME_SLUG}-paquete-desarrollador.zip')
        with zipfile.ZipFile(package, 'w', zipfile.ZIP_DEFLATED) as archive:
            archive.write(theme, os.path.basename(theme))
            archive.write(README, 'LEEME-IMPLEMENTACION.md')
        print(f'{package} ({os.path.getsize(package) / 1048576:.1f} MB)')


if __name__ == '__main__':
    sys.stdout.reconfigure(encoding='utf-8')
    main()
