/**
 * video-orient.js – Auto-detect video orientation and apply CSS classes.
 *
 * Finds all .bi-video-player elements, listens for `loadedmetadata`,
 * and toggles `is-portrait` / `is-landscape` on the parent .bi-video-wrap.
 *
 * Portrait  = videoHeight > videoWidth  (e.g. 9:16, 3:4)
 * Landscape = videoWidth >= videoHeight (e.g. 16:9, 4:3, 1:1)
 */
(function () {
  'use strict';

  function classifyVideo(video) {
    var wrap = video.closest('.bi-video-wrap');
    if (!wrap) return;

    var w = video.videoWidth;
    var h = video.videoHeight;

    if (!w || !h) return; // metadata not loaded yet

    if (h > w) {
      wrap.classList.add('is-portrait');
      wrap.classList.remove('is-landscape');
    } else {
      wrap.classList.add('is-landscape');
      wrap.classList.remove('is-portrait');
    }
  }

  function init() {
    var videos = document.querySelectorAll('.bi-video-player');
    for (var i = 0; i < videos.length; i++) {
      var video = videos[i];

      // If metadata is already loaded (e.g. cached), classify immediately
      if (video.readyState >= 1) {
        classifyVideo(video);
      }

      // Listen for metadata load
      video.addEventListener('loadedmetadata', function () {
        classifyVideo(this);
      });
    }
  }

  // Run on DOM ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
