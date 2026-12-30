(function($){ 'use strict';
  $(document).on('click','.cla-media-choose',function(e){ e.preventDefault();
    var card=$(this).closest('.cla-media-field');
    var frame=wp.media({title:'Select image',button:{text:'Use this image'},multiple:false,library:{type:'image'}});
    frame.on('select',function(){var image=frame.state().get('selection').first().toJSON();card.find('.cla-media-id').val(image.id);card.find('.cla-media-preview').attr('src',image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url);}); frame.open();
  });
  $(document).on('click','.cla-media-clear',function(e){e.preventDefault();var card=$(this).closest('.cla-media-field');card.find('.cla-media-id').val('');card.find('.cla-media-preview').attr('src','');});
})(jQuery);
