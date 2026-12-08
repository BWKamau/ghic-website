(function (wp) {
  "use strict";

  if (!wp || !wp.plugins || !wp.editor || !wp.element || !wp.data || !wp.components) {
    return;
  }

  var createElement = wp.element.createElement;
  var PluginDocumentSettingPanel = wp.editor.PluginDocumentSettingPanel;
  var useSelect = wp.data.useSelect;
  var useDispatch = wp.data.useDispatch;
  var Button = wp.components.Button;
  var TextControl = wp.components.TextControl;
  var TextareaControl = wp.components.TextareaControl;
  var SelectControl = wp.components.SelectControl;

  function getPhotoSlots(content) {
    var expression = /<div\b[^>]*class=["'][^"']*\bimage-placeholder\b[^"']*["'][^>]*>([\s\S]*?)<\/div>/gi;
    var matches;
    var counts = {};
    var slots = [];
    var decoder = document.createElement("textarea");

    while ((matches = expression.exec(content || "")) !== null) {
      var labelMatch = matches[1].match(/<span\b[^>]*>([\s\S]*?)<\/span>/i);
      if (!labelMatch) {
        continue;
      }

      decoder.innerHTML = labelMatch[1].replace(/<[^>]*>/g, "");
      var label = decoder.value.trim();
      if (!label || /video/i.test(label)) {
        continue;
      }

      var base = label.toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/[^a-z0-9]+/g, "-")
        .replace(/^-|-$/g, "");
      if (!base) {
        continue;
      }

      counts[base] = (counts[base] || 0) + 1;
      var key = counts[base] === 1 ? base : base + "-" + counts[base];
      var instructionMatch = matches[1].match(/<small\b[^>]*>([\s\S]*?)<\/small>/i);
      var instruction = "";
      if (instructionMatch) {
        decoder.innerHTML = instructionMatch[1].replace(/<[^>]*>/g, "");
        instruction = decoder.value.trim();
      }

      slots.push({
        key: key,
        label: label,
        instruction: instruction
      });
    }

    return slots;
  }

  function PublishingGuide(props) {
    var items = props.postType === "ghic_gallery"
      ? [
          "Create one album for the event and choose or upload several photos at once.",
          "Add useful alt text and optional captions; reorder or remove photos as needed.",
          "The first photo becomes the album cover. Add a title and short description.",
          "Use approved GHIC photography; confirm consent before identifying people."
        ]
      : [
          "Write a clear title and add the update story.",
          "Add a short Excerpt for the Updates page card.",
          "Set a Featured image using an approved project photo.",
          "Check the publication date, preview, then Publish."
        ];

    return createElement(
      "ol",
      null,
      items.map(function (item, index) {
        return createElement("li", { key: index }, item);
      })
    );
  }

  function GalleryAlbumEditor(props) {
    var photos = props.photos;
    var useState = wp.element.useState;
    var useEffect = wp.element.useEffect;
    var state = useState({});
    var imageUrls = state[0];
    var setImageUrls = state[1];
    var imageKey = photos.map(function (photo) { return photo.id; }).join(",");

    useEffect(function () {
      photos.forEach(function (photo) {
        if (!photo.id || imageUrls[photo.id] || !wp.media) {
          return;
        }

        var attachment = wp.media.attachment(photo.id);
        attachment.fetch().done(function () {
          var sizes = attachment.get("sizes") || {};
          var url = sizes.medium ? sizes.medium.url : attachment.get("url");
          setImageUrls(function (current) {
            return Object.assign({}, current, { [photo.id]: url });
          });
        });
      });
    }, [imageKey]);

    function updatePhotos(nextPhotos) {
      props.onChange(nextPhotos);
      if (nextPhotos.length && nextPhotos[0].id !== props.featuredMedia) {
        props.onFeaturedImage(nextPhotos[0].id);
      }
    }

    function addPhotos() {
      var frame = wp.media({
        title: "Add photos to this GHIC event album",
        button: { text: "Add selected photos" },
        library: { type: "image" },
        multiple: true
      });

      frame.on("select", function () {
        var selected = frame.state().get("selection").toJSON();
        var known = {};
        photos.forEach(function (photo) { known[photo.id] = true; });
        var added = selected.filter(function (photo) {
          return !known[photo.id];
        }).map(function (photo) {
          return {
            id: photo.id,
            alt: photo.alt || "",
            caption: photo.caption || ""
          };
        });

        if (!added.length) {
          return;
        }

        var next = photos.concat(added);
        updatePhotos(next);
        added.forEach(function (photo) {
          var attachment = wp.media.attachment(photo.id);
          var sizes = attachment.get("sizes") || {};
          var url = sizes.medium ? sizes.medium.url : attachment.get("url");
          if (url) {
            setImageUrls(function (current) {
              return Object.assign({}, current, { [photo.id]: url });
            });
          } else {
            attachment.fetch().done(function () {
              var fetchedSizes = attachment.get("sizes") || {};
              setImageUrls(function (current) {
                return Object.assign({}, current, {
                  [photo.id]: fetchedSizes.medium ? fetchedSizes.medium.url : attachment.get("url")
                });
              });
            });
          }
        });
      });

      frame.open();
    }

    function updatePhoto(index, fields) {
      var next = photos.map(function (photo, photoIndex) {
        return photoIndex === index ? Object.assign({}, photo, fields) : photo;
      });
      updatePhotos(next);
    }

    function removePhoto(index) {
      var next = photos.filter(function (_photo, photoIndex) {
        return photoIndex !== index;
      });
      updatePhotos(next);
      if (!next.length && props.featuredMedia) {
        props.onFeaturedImage(0);
      }
    }

    function movePhoto(index, direction) {
      var target = index + direction;
      if (target < 0 || target >= photos.length) {
        return;
      }
      var next = photos.slice();
      var moved = next.splice(index, 1)[0];
      next.splice(target, 0, moved);
      updatePhotos(next);
    }

    return createElement(
      "div",
      { className: "ghic-cm-album-editor" },
      createElement(
        "p",
        { className: "ghic-cm-sidebar-intro" },
        "Add every approved photo that belongs in this event album. Choose or upload several now, then use the Add more photos button for later batches. Add alt text and captions, then reorder the photos; the first photo is the album cover."
      ),
      createElement(
        Button,
        { variant: "primary", onClick: addPhotos, className: "ghic-cm-add-photos" },
        photos.length ? "Add more photos" : "Choose or upload photos"
      ),
      createElement(
        "p",
        { className: "ghic-cm-photo-count", "aria-live": "polite" },
        photos.length ? photos.length + (photos.length === 1 ? " photo in this album" : " photos in this album") : "No photos added yet."
      ),
      photos.length
        ? createElement(
            "div",
            { className: "ghic-cm-album-list" },
            photos.map(function (photo, index) {
              return createElement(
                "article",
                { className: "ghic-cm-album-photo", key: photo.id },
                imageUrls[photo.id]
                  ? createElement("img", { src: imageUrls[photo.id], alt: photo.alt || "" })
                  : createElement("div", { className: "ghic-cm-sidebar-empty" }, "Loading photo…"),
                createElement("div", { className: "ghic-cm-album-photo-number" }, "PHOTO " + String(index + 1).padStart(2, "0")),
                createElement(
                  "div",
                  { className: "ghic-cm-album-photo-actions" },
                  createElement(Button, {
                    variant: "tertiary",
                    disabled: index === 0,
                    onClick: function () { movePhoto(index, -1); },
                    "aria-label": "Move photo " + (index + 1) + " earlier"
                  }, "↑"),
                  createElement(Button, {
                    variant: "tertiary",
                    disabled: index === photos.length - 1,
                    onClick: function () { movePhoto(index, 1); },
                    "aria-label": "Move photo " + (index + 1) + " later"
                  }, "↓"),
                  createElement(Button, {
                    variant: "tertiary",
                    isDestructive: true,
                    onClick: function () { removePhoto(index); },
                    "aria-label": "Remove photo " + (index + 1)
                  }, "Remove")
                ),
                createElement(TextControl, {
                  label: "Alt text",
                  help: "Describe what is visible in the photo.",
                  value: photo.alt || "",
                  onChange: function (value) { updatePhoto(index, { alt: value }); }
                }),
                createElement(TextControl, {
                  label: "Caption (optional)",
                  value: photo.caption || "",
                  onChange: function (value) { updatePhoto(index, { caption: value }); }
                })
              );
            })
          )
        : null
    );
  }

  function PagePhotoFields(props) {
    var image = props.image || {};

    function update(fields) {
      var next = Object.assign({}, props.images, {
        [props.slot.key]: Object.assign({}, image, fields)
      });
      props.editPost({
        meta: Object.assign({}, props.meta, { _ghic_page_images: next })
      });
    }

    function choosePhoto() {
      var frame = wp.media({
        title: "Choose an approved GHIC photo",
        button: { text: "Use this photo" },
        library: { type: "image" },
        multiple: false
      });

      frame.on("select", function () {
        var attachment = frame.state().get("selection").first().toJSON();
        update({
          id: attachment.id,
          alt: attachment.alt || "",
          caption: image.caption || ""
        });
      });

      frame.open();
    }

    function removePhoto() {
      var next = Object.assign({}, props.images);
      delete next[props.slot.key];
      props.editPost({
        meta: Object.assign({}, props.meta, { _ghic_page_images: next })
      });
    }

    return createElement(
      "div",
      { className: "ghic-cm-sidebar-photo" },
      createElement("strong", null, props.slot.label),
      props.slot.instruction
        ? createElement("p", { className: "ghic-cm-sidebar-hint" }, props.slot.instruction)
        : null,
      image.url
        ? createElement("img", { src: image.url, alt: image.alt || "" })
        : createElement("div", { className: "ghic-cm-sidebar-empty" }, "No photo selected"),
      createElement(
        "div",
        { className: "ghic-cm-sidebar-actions" },
        createElement(Button, { variant: "secondary", onClick: choosePhoto }, image.id ? "Change photo" : "Choose photo"),
        image.id ? createElement(Button, { variant: "tertiary", isDestructive: true, onClick: removePhoto }, "Remove") : null
      ),
      image.id
        ? createElement(
            "div",
            { className: "ghic-cm-sidebar-fields" },
            createElement(TextControl, {
              label: "Alt text",
              help: "Describe what is visible in the photo.",
              value: image.alt || "",
              onChange: function (value) { update({ alt: value }); }
            }),
            createElement(TextControl, {
              label: "Caption (optional)",
              value: image.caption || "",
              onChange: function (value) { update({ caption: value }); }
            })
          )
        : null
    );
  }

  function MilestoneEditor(props) {
    function update(key, value) {
      props.editPost({
        meta: Object.assign({}, props.meta, { [key]: value })
      });
    }

    return createElement(
      "div",
      { className: "ghic-cm-milestone-form" },
      createElement("p", { className: "ghic-cm-sidebar-intro" }, "Add a project milestone and choose where it appears on the About and Updates pages."),
      createElement(TextControl, {
        label: "Date or period",
        value: props.meta._ghic_milestone_date || "",
        onChange: function (value) { update("_ghic_milestone_date", value); }
      }),
      createElement(TextareaControl, {
        label: "Summary",
        value: props.meta._ghic_milestone_summary || "",
        rows: 4,
        onChange: function (value) { update("_ghic_milestone_summary", value); }
      }),
      createElement(SelectControl, {
        label: "Show this milestone on",
        value: props.meta._ghic_milestone_placement || "updates",
        options: [
          { label: "Updates page", value: "updates" },
          { label: "About page", value: "about" },
          { label: "Both pages", value: "both" }
        ],
        onChange: function (value) { update("_ghic_milestone_placement", value); }
      })
    );
  }

  function GHICEditorPanel() {
    var post = useSelect(function (select) {
      var editor = select("core/editor");
      return {
        postType: editor.getCurrentPostType(),
        content: editor.getEditedPostContent(),
        meta: editor.getEditedPostAttribute("meta") || {},
        featuredMedia: editor.getEditedPostAttribute("featured_media") || 0
      };
    }, []);
    var editPost = useDispatch("core/editor").editPost;
    var slots = post.postType === "page" ? getPhotoSlots(post.content) : [];
    var images = post.meta._ghic_page_images || {};

    if (post.postType === "page" && !slots.length) {
      return null;
    }
    if (post.postType !== "page" && post.postType !== "ghic_update" && post.postType !== "ghic_gallery" && post.postType !== "ghic_milestone") {
      return null;
    }

    return createElement(
      PluginDocumentSettingPanel,
      {
        name: "ghic-content-manager",
        title: post.postType === "page" ? "GHIC page photos" : post.postType === "ghic_gallery" ? "Event album photos" : post.postType === "ghic_milestone" ? "Milestone details" : "GHIC publishing guide",
        className: "ghic-cm-editor-panel"
      },
      post.postType === "ghic_gallery"
        ? createElement(GalleryAlbumEditor, {
            photos: Array.isArray(post.meta._ghic_gallery_photos) && post.meta._ghic_gallery_photos.length
              ? post.meta._ghic_gallery_photos
              : post.featuredMedia
                ? [{ id: post.featuredMedia, alt: "", caption: "" }]
                : [],
            featuredMedia: post.featuredMedia,
            onChange: function (photos) {
              editPost({ meta: Object.assign({}, post.meta, { _ghic_gallery_photos: photos }) });
            },
            onFeaturedImage: function (imageId) {
              editPost({ featured_media: imageId });
            }
          })
        : post.postType === "page"
        ? createElement(
            "div",
            null,
            createElement("p", { className: "ghic-cm-sidebar-intro" }, "Choose a photo for a marked spot. Upload an approved image or select one from the Media Library. Unselected spots remain as placeholders."),
            slots.map(function (slot) {
              var selectedImage = images[slot.key] || {};
              return createElement(PagePhotoFields, {
                key: slot.key,
                slot: slot,
                image: selectedImage,
                images: images,
                meta: post.meta,
                editPost: editPost
              });
            })
          )
        : post.postType === "ghic_milestone"
        ? createElement(MilestoneEditor, { meta: post.meta, editPost: editPost })
        : createElement(PublishingGuide, { postType: post.postType })
    );
  }

  wp.plugins.registerPlugin("ghic-content-manager", {
    render: GHICEditorPanel,
    icon: "format-image"
  });
})(window.wp);
