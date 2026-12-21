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
      function fetchChoices() {
        if (!request) request = window.wp.apiFetch({ path: "/agarwal/v1/choices" }).catch(function (e) { request = null; throw e; });
        request.then(function (result) { if (mounted) { setData(result); setError(false); } }).catch(function () { if (mounted) setError(true); });
      }
      function refresh() { fetchChoices(); }
      window.addEventListener("agarwal:refresh-records",refresh);
      fetchChoices();
      return function () { mounted = false; window.removeEventListener("agarwal:refresh-records",refresh); };
    }, []);
    return [data, error];
  }
  function preview(props, name) { const rendered=h(SSR,{block:"agarwal/"+name,attributes:props.attributes,httpMethod:"POST"});return name==="person"?rendered:h(ui.Disabled,null,rendered); }
  function select(label, value, options, onChange) {
    return h(ui.ComboboxControl, { label: label, value: String(value || ""), options: options || [], onChange: function (id) { onChange(id || ""); } });
  }
  function frame(props, title, controls, content, error, className) {
    return h("div", editor.useBlockProps(className ? { className: className } : {}),
      h(editor.InspectorControls, null, h(ui.PanelBody, { title: title }, controls)),
      error && h(ui.Notice, { status: "error", isDismissible: false }, "Record choices could not load. Use Refresh records to try again."), content,
      props.isSelected && h("div", { className:"agarwal-block-controls" }, h("strong",null,title), controls,
        h(ui.Button,{variant:"tertiary",onClick:function(){request=null;window.dispatchEvent(new Event("agarwal:refresh-records"));}},"Refresh records")));
  }
  function ordered(props, field, label, options) {
    const ids = props.attributes[field] || [];
    const selected = ids.map(String);
    function update(next) { props.setAttributes({ [field]: next }); }
    function move(index, direction) {
      const next = ids.slice(); const other = index + direction;
      [next[index], next[other]] = [next[other], next[index]]; update(next);
    }
    return h("div", null, h("p", null, "Choose, add, remove, and arrange records."),
      ids.map(function (id, index) {
        const choices = (options || []).filter(function (item) { return String(item.value) === String(id) || !selected.includes(String(item.value)); });
        if (id && !choices.some(function (item) { return String(item.value) === String(id); })) choices.push({ value: String(id), label: "Unavailable: " + id + " — replace or remove" });
        return h("div", { key: index, className: "agarwal-record-control" },
          select(label + " " + (index + 1), id, choices, function (value) { const next = ids.slice(); if (value) next[index] = /^\d+$/.test(String(value)) ? Number(value) : String(value); else next.splice(index, 1); update(next); }),
          h(ui.Button, { variant: "secondary", disabled: index === 0, onClick: function () { move(index, -1); }, label: "Move up" }, "↑"),
          h(ui.Button, { variant: "secondary", disabled: index === ids.length - 1, onClick: function () { move(index, 1); }, label: "Move down" }, "↓"),
          h(ui.Button, { isDestructive: true, onClick: function () { update(ids.filter(function (_, i) { return i !== index; })); } }, "Remove"));
      }),
      select("Add " + label, "", (options || []).filter(function (item) { return !selected.includes(String(item.value)); }), function (id) { if (id) update(ids.concat(Number(id))); }));
  }
  function register(name, edit, nested) {
    blocks.registerBlockType("agarwal/" + name, { edit: edit, save: function () { return nested ? h(editor.InnerBlocks.Content) : null; } });
  }
  register("paper", function (props) {
    const [choices, error] = useChoices();
    const picker = select("Publication", props.attributes.paperId, choices.publication, function (id) { props.setAttributes({ paperId: id }); });
    const controls = h(React.Fragment, null, picker, h(ui.ToggleControl, { label: "Compact research link", checked: props.attributes.compact, onChange: function (value) { props.setAttributes({ compact: value }); } }));
    return frame(props, "Publication reference", controls, props.attributes.paperId ? preview(props, "paper") : h(ui.Placeholder,{label:"Choose a publication"},!props.isSelected&&picker), error);
  });
  register("paper-list", function (props) {
    const [choices, error] = useChoices();
    const compact = props.attributes.compact;
    const controls = h(React.Fragment, null,
      h(ui.ToggleControl, { label: "Compact research style", checked: compact, onChange: function (value) { props.setAttributes({ compact: value }); } }),
      ordered(props, "paperIds", "Publication", choices.publication));
    return frame(props, "Selected publications", controls, props.attributes.paperIds.length ? preview(props, "paper-list") : h(ui.Placeholder, { label: "Selected publications" }, !props.isSelected&&controls), error);
  });
  register("media", function (props) {
    const [choices, error] = useChoices();
    const placement = (props.context||{})["agarwal/mediaPlacement"];
    React.useEffect(function(){if(placement && props.attributes.placement!==placement)props.setAttributes({placement});},[placement,props.attributes.placement]);
    const picker = select("Media Card", props.attributes.mediaId, choices.media_card, function (id) { props.setAttributes({ mediaId: id, legacyContent:"" }); });
    const controls = h(React.Fragment, null, picker,
      h(ui.Button,{variant:"secondary",onClick:function(){props.setAttributes({mediaId:"",legacyContent:""});}},"Remove image"),
      !placement&&h(ui.SelectControl, { label: "Placement", value: props.attributes.placement, options: [{ value: "home", label: "Home slide" }, { value: "research", label: "Research figure" }], onChange: function (value) { props.setAttributes({ placement: value }); } }),
      h(ui.SelectControl, { label: "Framing / Home heading emphasis", value: props.attributes.topic, options: [{ value: "", label: "Default" }, { value: "quantum", label: "Quantum materials" }, { value: "photonics", label: "Photonics" }, { value: "phase", label: "Phase change" }], onChange: function (value) { props.setAttributes({ topic: value }); } }));
    return frame(props, "Media Card", controls, props.attributes.mediaId || props.attributes.legacyContent ? preview(props, "media") : h(ui.Placeholder, { label: "Choose a Media Card" }, !props.isSelected && picker), error, (placement || props.attributes.placement) === "research" ? "agarwal-editor-research-media" : "");
  });
  register("slideshow", function () {
    return h("div", editor.useBlockProps({ className: "agarwal-editor-slides" }),
      h("p", { className: "agarwal-editor-note" }, "All slides stay visible while editing. Website playback changes slides every four seconds."),
      h(editor.InnerBlocks, { allowedBlocks: ["agarwal/media"], template: [["agarwal/media", { placement: "home", topic: "quantum" }], ["agarwal/media", { placement: "home", topic: "photonics" }], ["agarwal/media", { placement: "home", topic: "phase" }]], renderAppender:editor.InnerBlocks.ButtonBlockAppender }));
  }, true);
  register("person", function (props) {
    const [choices, error] = useChoices();
    const picker = select("Person", props.attributes.personId, choices.person, function (id) { props.setAttributes({ personId: id, legacyContent:"" }); });
    function photo(id){props.setAttributes({photoId:Number(id)||0,photoSelected:true});window.wp.data.dispatch("core/block-editor").replaceInnerBlocks(props.clientId,[],false);}
    const controls = h(React.Fragment,null,picker,
      h(editor.MediaUploadCheck,null,h(editor.MediaUpload,{allowedTypes:["image"],value:props.attributes.photoId,onSelect:function(media){photo(media.id);},render:function(control){return h(ui.Button,{variant:"secondary",onClick:control.open},props.attributes.photoId?"Replace photo":"Choose photo");}})),
      h(ui.Button,{variant:"secondary",onClick:function(){photo(0);}},"Remove photo"));
    return frame(props, "PhD card", controls, h(React.Fragment, null,
      !props.attributes.personId && !props.isSelected && picker,
      (props.attributes.personId || props.attributes.legacyContent) && preview(props, "person")), error);
  }, true);
  register("phd-grid", function (props) {
    function addCard() {
      const card = blocks.createBlock("agarwal/person", { photoSelected: true });
      const store = window.wp.data.dispatch("core/block-editor");
      store.insertBlocks(card, window.wp.data.select("core/block-editor").getBlockOrder(props.clientId).length, props.clientId);
      store.selectBlock(card.clientId);
    }
    return h("div", editor.useBlockProps({className:"agarwal-editor-phd-grid"}),
      h(editor.InnerBlocks, {allowedBlocks:["agarwal/person"],templateLock:props.attributes.templateLock || false,
        renderAppender:function(){return h(ui.Button,{variant:"secondary",icon:"plus",onClick:addCard},"Add PhD card");}}));
  }, true);
  ["publications"].forEach(function (name) {
    register(name, function (props) {
      return h("div", editor.useBlockProps(), h("p", { className: "agarwal-editor-note" }, name === "publications" ? "All published papers, newest Publication date first. Ten per page; filters work in Preview." : "All published Alumni, newest graduation year first."), preview(props, name));
    });
  });
  register("alumni",function(props){
    const [choices,error]=useChoices();
    const selected=props.attributes.mode==="selected";
    const controls=h(React.Fragment,null,h(ui.SelectControl,{label:"Alumni display",value:props.attributes.mode,options:[{value:"all",label:"All published alumni"},{value:"selected",label:"Choose and order alumni"}],onChange:function(mode){props.setAttributes({mode,legacyContent:""});}}),selected&&ordered(props,"personIds","Alumnus",choices.alumni));
    return frame(props,"Alumni",controls,preview(props,"alumni"),error);
  });
  register("news", function (props) {
    const [choices, error] = useChoices();
    const selected = props.attributes.mode === "selected";
    const controls = h(React.Fragment, null,
      h(ui.SelectControl, { label: "News display", value: props.attributes.mode, options: [{ value: "catalog", label: "All stories: newest first" }, { value: "selected", label: "Choose and order stories" }], onChange: function (value) { props.setAttributes({ mode: value }); } }),
      selected && ordered(props, "newsIds", "News story", choices.lab_news));
    return frame(props, "News records", controls, selected && !props.attributes.newsIds.length ? h(ui.Placeholder, { label: "Choose news stories" }, !props.isSelected&&controls) : preview(props, "news"), error);
  });
  blocks.registerBlockVariation("agarwal/news",{name:"selected-stories",title:"Selected news",attributes:{mode:"selected"},isDefault:true,scope:["inserter"],isActive:["mode"]});
  blocks.registerBlockVariation("agarwal/news",{name:"news-archive",title:"News archive",attributes:{mode:"catalog"},scope:["inserter"],isActive:["mode"]});
})(window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.serverSideRender);
