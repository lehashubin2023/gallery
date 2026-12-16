# Windows x64

Run from the project root using Docker Compose with Linux containers.

```sh
docker compose run --rm --build nativephp
```

The build profile runs separately from the web services. It installs dependencies from the lock files and builds the frontend in a temporary directory. The named Docker volume caches downloads.

Set `APP_NAME`, `NATIVEPHP_APP_AUTHOR`, `NATIVEPHP_APP_ID` and `NATIVEPHP_APP_VERSION` in the project .env. Keep the ID stable and increment the version for each release to trigger migrations. The build generates a separate app key, disables auto-updates and excludes development data. It does not sign or publish the installer.

The installer and the unpacked application are written to `nativephp/electron/dist/`. Keep the whole `win-unpacked` directory together. Close the unpacked application before rebuilding.
