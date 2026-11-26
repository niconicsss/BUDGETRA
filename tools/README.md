# tools/

Programs the app calls, kept beside the code so each machine can run them
without a system-wide install. Their binaries are gitignored.

## ffmpeg (Captura video maker)

The itinerary's Captura panel turns picked photos into an MP4 with ffmpeg.
Without it the Video option stays unavailable and Collage still works.

`App\Services\CapturaVideoService` looks for ffmpeg in this order:

1. `FFMPEG_BINARY` in `.env`, a full path to `ffmpeg` / `ffmpeg.exe`
2. `tools/ffmpeg/bin/ffmpeg.exe` (Windows) or `tools/ffmpeg/bin/ffmpeg` (macOS/Linux)
3. `ffmpeg` on the system PATH

### Set up on a new machine (Windows)

1. Download a build that includes libx264, such as the "full" release build
   from https://www.gyan.dev/ffmpeg/builds/
2. Unzip it and rename the folder to `ffmpeg`, so the program sits at
   `tools/ffmpeg/bin/ffmpeg.exe`.
3. Check it: `tools\ffmpeg\bin\ffmpeg.exe -version`

The build is about 700MB, over GitHub's 100MB file limit, which is why
`/tools/ffmpeg/` is in `.gitignore`. Don't commit it.

On macOS or Linux, installing ffmpeg system-wide (`brew install ffmpeg`,
`apt install ffmpeg`) is enough, since step 3 finds it on the PATH.
