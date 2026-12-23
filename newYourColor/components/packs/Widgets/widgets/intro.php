<?php
defined( 'ABSPATH' ) || exit;


class Theme__WidgetModel__intro extends WP_Widget {
    function __construct() {
        $widget_ops = array( 
            'classname' => 'theme__intro',
        );
        parent::__construct( 'intro', '[Widget] إنترو', $widget_ops );
    }
    public function widget( $args, $instance ) {
        $title = '';
        if( isset($instance['title']) ) {
            $title = $instance['title'];
        }
        
        $url = '';
        if( isset($instance['url']) ) {
            $url = $instance['url'];
        }
        $button_name = '';
        if( isset($instance['button_name']) ) {
            $button_name = $instance['button_name'];
        }
        $button_number = '';
        if( isset($instance['button_number']) ) {
            $button_number = $instance['button_number'];
        }
        $description = '';
        if( isset($instance['description']) ) {
            $description = $instance['description'];
        }
        $images = '';
        if( isset($instance['images']) ) {
            $images = $instance['images'];
        }
       
        $text = $title;
        $words = explode(" ", $text); // تقسيم الجملة إلى كلمات
        $result = "";
        
        foreach ($words as $key => $word) {
            if ($key == 1 || $key == 2) { // التحقق إذا كانت الكلمة الحالية هي الثانية أو الثالثة
                $result .= "<strong>" . $word . "</strong> ";
            } else {
                $result .= $word . " ";
            }
        }
         $intro = '';
        if( isset($instance['intro']) ) {
            $intro = $instance['intro'];
        }
        $intro = is_array($intro) ? array_values(array_filter($intro, function($slide){ return is_array($slide) && ( !empty($slide['title']) || !empty($slide['images']['url']) ); })) : array();
        if( empty($intro) ) return;
        $has_form = empty($instance['hide_form']);
        $clients = '';
        if( isset($instance['clients']) ) {
            $clients = $instance['clients'];
        }
        $title_clients = '';
        if( isset($instance['title_clients']) ) {
            $title_clients = $instance['title_clients'];
        }
        $Whatsapp = get_option('Whatsapp');
        $Phone = get_option('Phone');
        echo '<div class="page-concept'.($has_form ? ' has-form' : '').'">';
            echo '<div class="container-page-intro">';
                foreach($intro as $i => $intropost ){
                    $intropost = array_merge(array('title'=>'','description'=>'','contactlink'=>'','contactus'=>'','images'=>array()), $intropost);
                    echo'<div class="YC-intro-yu">';
                        $text = esc_html($intropost['title']);
                        $words = explode(" ", $text); // تقسيم الجملة إلى كلمات
                        $result = "";
                            
                        foreach ($words as $key => $word) {
                            if ($key == 1 || $key == 2) { // التحقق إذا كانت الكلمة الحالية هي الثانية أو الثالثة
                                $result .= "<strong>".$word."</strong> ";
                            }else {
                                $result .= $word . " ";
                            }
                        }
                        echo'<div class="slider-intro">';
                            echo'<div class="info-cover">';
                                $tag = $i === 0 ? 'h1' : 'div';
                                echo '<'.$tag.' class="title-intro">'.$result.'</'.$tag.'>';
                                
                               echo '<p>'.wp_kses_post($intropost['description']).'</p>';  
                                echo '<div class="intro_buttun">';

                                    if( $intropost['contactus'] !== '' ) echo'<a class="content-btn" href="'.esc_url($intropost['contactlink']).'">'.esc_html($intropost['contactus']).'</a>';
                                    
                                echo'</div>';
                                if( !empty(trim($url)) ) {
                                    echo'<a class="contact-us-btn" href="'.esc_url($url).'">'.esc_html($button_name).'</a>'; 
                                }
                            echo'</div>';
                        echo'</div>';
                        if(IsSpeed() == false){
                            
                        
                            echo '<div class="img_back-yu" data-loader-style="--bg-intro:url('.esc_url(isset($intropost['images']['url']) ? $intropost['images']['url'] : '').')"></div>';   
                        }
                    echo'</div>';
                }
            echo '</div>';
            if( $has_form ) {
                $form_title = empty($instance['form_title']) ? 'اطلب عرض سعر' : $instance['form_title'];
                echo '<div class="y y-qw"><div class="y-w">'.yc_quote_form($form_title).'</div></div>';
            }
            /*echo '<div class="YC-container-lest">';
                echo '<div class="container">';
                    echo '<div class="YC-container-lest-boxed">';
                        echo '<div class="clients-titles_concept">';
                            echo'<h1>'.$title_clients.'</h1>';
                        echo '</div>';
                        echo '<div class="clients_concept">';
                            foreach($clients as $box){
                                echo '<div class="clients_list">';
                                    if(IsSpeed() == false){
                                    echo '<div class="images_clients">';
                                        echo '<img width="100%" height="100%" alt="'.get_option('Sitename').'" data-loader-src="'.$box['images']['url'].'"/>';
                                    echo '</div>';
                                    }
                                    
                                echo '</div>';
                            }
                        echo '</div>';
                    echo '</div>';
                echo '</div>';
            echo '</div>';*/
        echo '</div>';

    }
    public function form( $instance ) {

         WidgetInput(
            array(
                "instance" => $instance,
                "title"  => "نموذج عرض السعر فوق الصورة",
                "singleID" => "quote_form",
                "id"    => $this->get_field_id('quote_form'),
                "name"  => $this->get_field_name('quote_form'),
                "stack" => array(
                    array("title" => "عنوان النموذج", "type" => "text", "id" => $this->get_field_id("form_title"), "singleID" => "form_title", "name" => $this->get_field_name("form_title")),
                    array("title" => "إخفاء النموذج", "type" => "checkbox", "id" => $this->get_field_id("hide_form"), "singleID" => "hide_form", "name" => $this->get_field_name("hide_form")),
                ),
                "repeat"=> false,
            )
        );
         WidgetInput(
            array(
                "instance" => $instance,
                "title"  => "خصائص",
                "singleID" => "intro",
                "id"    => $this->get_field_id('intro'),
                "name"  => $this->get_field_name('intro'),
                "stack" => array(
                    
                    array(
                        "title"  => "العنوان",
                        "type"  => "text",
                        "id"    => $this->get_field_id("title"),
                        "singleID" => "title",
                        "name"    => $this->get_field_name("title"),
                    ),
                    
                    array(
                        "title"  => "الوصف",
                        "type"  => "textarea",
                        "id"    => $this->get_field_id("description"),
                        "singleID" => "description",
                        "name"    => $this->get_field_name("description"),
                    ),
                    array(
                        "title"  => "صورة ",
                        "type"  => "file",
                        "id"    => $this->get_field_id("images"),
                        "singleID" => "images",
                        "name"    => $this->get_field_name("images"),
                    ),
                    array(
                        "title"  => "الرابط",
                        "type"  => "text",
                        "id"    => $this->get_field_id("contactlink"),
                        "singleID" => "contactlink",
                        "name"    => $this->get_field_name("contactlink"),
                    ),
                    array(
                        "title"  => "اسم الزر",
                        "type"  => "text",
                        "id"    => $this->get_field_id("contactus"),
                        "singleID" => "contactus",
                        "name"    => $this->get_field_name("contactus"),
                    ),
                    
                      
                    
                    
                ),
                "repeat"=> true,
            )
        );
        /*WidgetInput(
            array(
                "instance" => $instance,
                "title"  => "اعدادات وادحيت عملائنا",
                "singleID" => "clients_intro",
                "id"    => $this->get_field_id('clients_intro'),
                "name"  => $this->get_field_name('clients_intro'),
                "stack" => array(
                    
                    array(
                        "title"  => "العنوان",
                        "type"  => "text",
                        "id"    => $this->get_field_id("title_clients"),
                        "singleID" => "title_clients",
                        "name"    => $this->get_field_name("title_clients"),
                    ),
                    
                ),
                "repeat"=> false
            )
        );*/
       /* WidgetInput(
            array(
                "instance" => $instance,
                "title"  => "صور العملاء",
                "singleID" => "clients",
                "id"    => $this->get_field_id('clients'),
                "name"  => $this->get_field_name('clients'),
                "stack" => array(
                    
                    array(
                        "title"  => "صورة العميل",
                        "type"  => "file",
                        "id"    => $this->get_field_id("images"),
                        "singleID" => "images",
                        "name"    => $this->get_field_name("images"),
                    ),
                ),
                "repeat"=> true
            )
        );*/
    }
    public function update( $new_instance, $old_instance ) {
        $instance = array();
        foreach( $new_instance as $k => $v ) {
            if( is_string($v) ) $v = stripslashes($v);
            $instance[$k] = ( ! empty( $v ) ) ? $v : '';
        }
        return $instance;
    }
}
function Theme__Widgets__intro() {
    register_widget( 'Theme__WidgetModel__intro' );
}
add_action( 'widgets_init', 'Theme__Widgets__intro' );