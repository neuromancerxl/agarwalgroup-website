(function (wp) {
  "use strict";
  wp.domReady(function () {
    const prepared = new Set();
    let working = false;
    function prepare() {
      const post = wp.data.select("core/editor");
      const canvas = wp.data.select("core/block-editor");
      if (!post || !canvas || post.getCurrentPostType() !== "page" || post.isSavingPost()) return;
      const id = post.getCurrentPostId();
      const current = canvas.getBlocks();
      if (working || !id || prepared.has(id) || !current.length) return;
      const content = wp.blocks.serialize(current);
      working = true;
      prepared.add(id);
      wp.apiFetch({path:"/agarwal/v1/editor-layout",method:"POST",data:{postId:id,content}}).then(function (result) {
        if (!result.changed) return;
        // Do not overwrite typing, undo, navigation, or other edits made during the request.
        if (post.getCurrentPostId() !== id || wp.blocks.serialize(canvas.getBlocks()) !== content) {
          prepared.delete(id); return;
        }
        const blocks = wp.blocks.parse(result.content);
        if (!blocks.length) return;
        wp.data.dispatch("core/block-editor").replaceBlocks(current.map(block=>block.clientId),blocks);
        wp.data.dispatch("core/notices").createNotice("info","Your existing layout is ready to edit here. Choose or replace cards, preview, then save this page.",{id:"agarwal-page-ready",isDismissible:true});
      }).catch(function () {
        wp.data.dispatch("core/notices").createNotice("warning","The existing layout could not be connected right now. Your page has not been saved or changed on the website.",{id:"agarwal-page-ready",isDismissible:true,actions:[{label:"Try again",onClick:function(){prepared.delete(id);prepare();}}]});
      }).finally(function () { working=false; setTimeout(prepare,0); });
    }
    wp.data.subscribe(prepare);
    prepare();
  });
})(window.wp);
