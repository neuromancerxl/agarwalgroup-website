(function (blocks, editor, ui, React, server) {
  "use strict";
  const h = React.createElement;
  const SSR = server.ServerSideRender || server.default || server;
  let request;
  function useChoices() {
    const [data, setData] = React.useState({});
    const [error, setError] = React.useState(false);
    React.useEffect(function () {
      let mounted = true;
      if (!request) request = window.wp.apiFetch({ path: "/agarwal/v1/choices" }).catch(function (e) { request = null; throw e; });
      request.then(function (result) { if (mounted) setData(result); }).catch(function () { if (mounted) setError(true); });
      return function () { mounted = false; };
    }, []);
    return [data, error];
  }
  function preview(props, name) { return h(ui.Disabled, null, h(SSR, { block: "agarwal/" + name, attributes: props.attributes })); }
  function select(label, value, options, onChange) {
    return h(ui.ComboboxControl, { label: label, value: String(value || ""), options: options || [], onChange: function (id) { onChange(id || ""); } });
  }
  function frame(props, title, controls, content, error) {
    return h("div", editor.useBlockProps(),
      h(editor.InspectorControls, null, h(ui.PanelBody, { title: title }, controls,
        h("p", null, "Publish records in their dashboard menu, then reload this editor to refresh the choices."))),
      error && h(ui.Notice, { status: "error", isDismissible: false }, "Record choices could not load. Save, reload, and check that Pods is active."), content);
  }
  function ordered(props, field, label, options, limit) {
    const ids = props.attributes[field] || [];
    function update(next) { props.setAttributes({ [field]: next }); }
    function move(index, direction) {
      const next = ids.slice(); const other = index + direction;
      [next[index], next[other]] = [next[other], next[index]]; update(next);
    }
    return h("div", null, h("p", null, "Choose and arrange up to " + limit + " records."),
      ids.map(function (id, index) {
        const choices = (options || []).filter(function (item) { return Number(item.value) === id || !ids.includes(Number(item.value)); });
        if (!choices.some(function (item) { return Number(item.value) === id; })) choices.push({ value: String(id), label: "Unavailable #" + id + " — replace or remove" });
        return h("div", { key: index, className: "agarwal-record-control" },
          select(label + " " + (index + 1), id, choices, function (value) { const next = ids.slice(); if (value) next[index] = Number(value); else next.splice(index, 1); update(next); }),
          h(ui.Button, { variant: "secondary", disabled: index === 0, onClick: function () { move(index, -1); }, label: "Move up" }, "↑"),
          h(ui.Button, { variant: "secondary", disabled: index === ids.length - 1, onClick: function () { move(index, 1); }, label: "Move down" }, "↓"),
          h(ui.Button, { isDestructive: true, onClick: function () { update(ids.filter(function (_, i) { return i !== index; })); } }, "Remove"));
      }),
      ids.length < limit && select("Add " + label, "", (options || []).filter(function (item) { return !ids.includes(Number(item.value)); }), function (id) { if (id) update(ids.concat(Number(id))); }));
  }
  function register(name, edit, nested) {
    blocks.registerBlockType("agarwal/" + name, { edit: edit, save: function () { return nested ? h(editor.InnerBlocks.Content) : null; } });
  }
  register("paper", function (props) {
    const [choices, error] = useChoices();
    const picker = select("Publication", props.attributes.paperId, choices.publication, function (id) { props.setAttributes({ paperId: id }); });
    const controls = h(React.Fragment, null, picker, h(ui.ToggleControl, { label: "Compact research link", checked: props.attributes.compact, onChange: function (value) { props.setAttributes({ compact: value }); } }));
    return frame(props, "Publication reference", controls, props.attributes.paperId ? preview(props, "paper") : picker, error);
  });
  register("paper-list", function (props) {
    const [choices, error] = useChoices();
    const compact = props.attributes.compact;
    const controls = h(React.Fragment, null,
      h(ui.ToggleControl, { label: "Research selection (maximum 3)", checked: compact, onChange: function (value) { props.setAttributes({ compact: value, paperIds: props.attributes.paperIds.slice(0, value ? 3 : 7) }); } }),
      ordered(props, "paperIds", "Publication", choices.publication, compact ? 3 : 7));
    return frame(props, "Selected publications", controls, props.attributes.paperIds.length ? preview(props, "paper-list") : h(ui.Placeholder, { label: "Selected publications" }, controls), error);
  });
  register("media", function (props) {
    const [choices, error] = useChoices();
    const picker = select("Media Card", props.attributes.mediaId, choices.media_card, function (id) { props.setAttributes({ mediaId: id }); });
    const controls = h(React.Fragment, null, picker,
      h(ui.SelectControl, { label: "Placement", value: props.attributes.placement, options: [{ value: "home", label: "Home slide" }, { value: "research", label: "Research figure" }], onChange: function (value) { props.setAttributes({ placement: value }); } }),
      h(ui.SelectControl, { label: "Framing / Home heading emphasis", value: props.attributes.topic, options: [{ value: "", label: "Default" }, { value: "quantum", label: "Quantum materials" }, { value: "photonics", label: "Photonics" }, { value: "phase", label: "Phase change" }], onChange: function (value) { props.setAttributes({ topic: value }); } }));
    return frame(props, "Media Card", controls, props.attributes.mediaId ? preview(props, "media") : h(ui.Placeholder, { label: "Media Card" }, picker), error);
  });
  register("slideshow", function () {
    return h("div", editor.useBlockProps({ className: "agarwal-editor-slides" }),
      h("p", { className: "agarwal-editor-note" }, "All slides stay visible while editing. Website playback changes slides every four seconds."),
      h(editor.InnerBlocks, { allowedBlocks: ["agarwal/media"], template: [["agarwal/media", { placement: "home", topic: "quantum" }], ["agarwal/media", { placement: "home", topic: "photonics" }], ["agarwal/media", { placement: "home", topic: "phase" }]] }));
  }, true);
  register("person", function (props) {
    const [choices, error] = useChoices();
    const picker = select("PhD record", props.attributes.personId, choices.person, function (id) { props.setAttributes({ personId: id }); });
    return frame(props, "PhD card", picker, h(React.Fragment, null,
      !props.attributes.personId && picker,
      h("p", { className: "agarwal-editor-note" }, "Select or replace the portrait with the normal Image block. Name, joining year, and biography come from People."),
      h(editor.InnerBlocks, { allowedBlocks: ["core/image"], template: [["core/image", { className: "member-photo", sizeSlug: "full", linkDestination: "none" }]], templateLock: "all" }),
      props.attributes.personId && preview(props, "person")), error);
  }, true);
  ["publications", "alumni"].forEach(function (name) {
    register(name, function (props) {
      return h("div", editor.useBlockProps(), h("p", { className: "agarwal-editor-note" }, name === "publications" ? "All published papers, newest Publication date first. Ten per page; filters work in Preview." : "All published Alumni, newest graduation year first."), preview(props, name));
    });
  });
  register("news", function (props) {
    const [choices, error] = useChoices();
    const selected = props.attributes.mode === "selected";
    const controls = h(React.Fragment, null,
      h(ui.SelectControl, { label: "News display", value: props.attributes.mode, options: [{ value: "catalog", label: "News page: newest first" }, { value: "selected", label: "Home: two chosen stories" }], onChange: function (value) { props.setAttributes({ mode: value }); } }),
      selected && ordered(props, "newsIds", "News story", choices.lab_news, 2));
    return frame(props, "News records", controls, selected && !props.attributes.newsIds.length ? h(ui.Placeholder, { label: "Home news" }, controls) : preview(props, "news"), error);
  });
})(window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.serverSideRender);
