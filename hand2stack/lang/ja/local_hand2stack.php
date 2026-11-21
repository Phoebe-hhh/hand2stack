<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * lang ja local hand2stack.php for Hand2STACK.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
$string['pluginname'] = 'Hand2STACK';
$string['mathpixappid'] = 'Mathpix App ID';
$string['mathpixappid_desc'] = 'Moodleプラグインのバックエンドで使用するMathpix App IDです。';
$string['mathpixappkey'] = 'Mathpix App Key';
$string['mathpixappkey_desc'] = 'Mathpix App Keyです。この値はMoodle設定に保存され、ブラウザには送信されません。';
$string['recognizer'] = '認識バックエンド';
$string['recognizer_desc'] = '手書きや写真を数式に変換するサービスです。小テストの設定ページで別のものを選ばない限り、これが使われます。実験中は変更しないでください。同じ実験の中で学習者ごとに異なるサービスで認識されることになります。下には選んだバックエンドの設定だけが表示されます。ほかのバックエンドの設定は保存されたままです。';
$string['recognizer_help'] = 'この小テストで手書きや写真を数式に変換するサービスです。すべての学習者の解答が同じ方法で認識されるよう、実験全体で同じバックエンドを使ってください。学習者が受験した後は変更できません。管理者がAPIキーを設定したバックエンドだけが表示されます。';
$string['recognizer_notconfigured'] = '{$a}（未設定のため認識できません）';
$string['recognizer_sitedefault'] = 'サイトの既定（{$a}）';
$string['recognizerforce'] = 'すべての小テストでこのバックエンドを使う';
$string['recognizerforce_desc'] = '各小テストの設定ページで選んだバックエンドを無視し、上のバックエンドですべて認識します。小テストごとの選択は保存されたままで、この設定をオフにすると再び使われます。';
$string['recognizerforced'] = 'サイト管理者により、すべての小テストで{$a}を使う設定になっています。';
$string['recognizer_mathpix'] = 'Mathpix';
$string['recognitionheading'] = '認識';
$string['enabled'] = 'Hand2STACKを有効にする';
$string['enabled_desc'] = 'Hand2STACKプラグインを有効または無効にします。';
$string['maxfilesize'] = '最大画像サイズ';
$string['maxfilesize_desc'] = 'アップロードできる画像サイズの上限（MB）です。';
$string['ratelimit'] = '1分あたりの認識リクエスト数';
$string['ratelimit_desc'] = '1ユーザが1分間に実行できる有料の画像・手書き認識の最大回数です。0の場合は安全な既定値20を使用します。この上限はすべてのバックエンドの合計です。ClaudeやDeepSeekの1回の認識はMathpixより高価なため、各サービス側でも利用額の上限を設定してください。';
$string['enablemobile'] = 'モバイルアップロードを有効にする';
$string['enablemobile_desc'] = 'QRコードを使ってモバイル端末から数式画像をアップロードできるようにします。';
$string['mobilebaseurl'] = 'モバイル用公開ベースURL';
$string['mobilebaseurl_desc'] = '通常は空欄のままにしてください。/projects などのサブディレクトリを含め、Moodle のサイト URL が自動で使われます。スマートフォンから別の外部 URL で Moodle にアクセスする必要がある場合にのみ設定してください。';
$string['uploadbtn'] = '数式画像をアップロード';
$string['mobileuploadbtn'] = 'モバイル数式アップロード';
$string['camerabtn'] = '写真を撮る';
$string['uploading'] = '認識中...';
$string['nofieldfound'] = '表示中の解答入力欄が見つかりませんでした。';
$string['recognizefailed'] = '認識に失敗しました。';
$string['requestfailed'] = 'リクエストを完了できませんでした。もう一度試すか、管理者に連絡してください。';
$string['ratelimitexceeded'] = '認識リクエストが多すぎます。1分待ってから再試行してください。';
$string['taskcleanupexpiredsessions'] = '期限切れの Hand2STACK セッションを削除';
$string['invalidfiletype'] = 'JPG、PNG、またはWebP画像をアップロードしてください。';
$string['filetoolarge'] = 'アップロードされた画像が大きすぎます。';
$string['emptyuploadedfile'] = 'アップロードされた画像が空です。';
$string['invalidimagecontents'] = 'アップロードされたファイルを有効な画像として読み込めませんでした。';
$string['imagedimensionstoolarge'] = 'アップロードされた画像の解像度が大きすぎます。';
$string['imagevalidationunavailable'] = 'サーバ側の画像検証を利用できません。PHPのFileinfoとGDが必要です。';
$string['unsupportedserverimageformat'] = 'このサーバではアップロードされた画像形式を読み込めません。JPGまたはPNG画像を使用してください。';
$string['missingmathpixcredentials'] = 'Mathpix App IDまたはApp Keyが設定されていません。';
$string['invaliduploadedfile'] = 'アップロードされたファイルが無効です。';
$string['curlrequired'] = 'PHP cURL拡張が必要です。';
$string['mathpixrequestfailed'] = 'Mathpixへのリクエストに失敗しました。';
$string['mathpixinvalidresponse'] = 'Mathpixから無効なレスポンスが返されました。';
$string['pluginnotenabled'] = 'Hand2STACKは無効です。';
$string['mobilenotenabled'] = 'モバイルアップロードは無効です。';
$string['sessionexpired'] = 'このモバイルアップロードセッションは期限切れです。';
$string['mobileuploadinstructions'] = '数式の写真を撮影してください。認識結果は、このセッションを作成したMoodleページへ送信されます。';
$string['mobileuploadcomplete'] = 'アップロードが完了しました。元のMoodleページに戻ってください。';
$string['nofilechosen'] = '先に画像を選択してください。';
$string['takephoto'] = '写真を撮る';
$string['usethisphoto'] = 'この写真を使用';
$string['recognizedresults'] = '認識結果';
$string['selectanswer'] = '結果を選択または編集してから答案に挿入してください。';
$string['recognizedworking'] = '認識された数学的な解答過程です。挿入する前に確認・編集してください:';
$string['selectpart'] = '記号をクリックするか、数式上をドラッグして範囲選択します。';
$string['recommendedanswer'] = '候補';
$string['approximation'] = '近似値';
$string['edited'] = '編集済み';
$string['restoreocr'] = 'OCR結果に戻す';
$string['stackpreview'] = 'STACK入力プレビュー:';
$string['convertedstack'] = 'STACK用変換結果:';
$string['freetextpreview'] = '自由記述の解答過程プレビュー:';
$string['originalwork'] = '元の解答';
$string['confirmrecognition'] = '認識内容を確認';
$string['freetextworkflow'] = '写真 / iPad 手書き → Free text';
$string['recognizedfullanswer'] = '認識された解答全文・編集可能';
$string['freetexthelp'] = '文章は直接編集でき、数式には ASCII 数学記号を使用します。段落と改行は保持されます。';
$string['editedhighlighthelp'] = '変更した文字は青色で表示されます。';
$string['directsubmithelp'] = 'ここでの編集内容が Free-text の解答として直接使用されます。';
$string['zoomin'] = '拡大';
$string['zoomout'] = '縮小';
$string['resetzoom'] = '表示倍率をリセット';
$string['dragimage'] = '拡大した画像をドラッグして確認できます';
$string['insertanswer'] = '答案欄に挿入';
$string['rawlatex'] = 'LaTeX';
$string['recognizedformat'] = '編集可能な結果';
$string['asciimath'] = 'ASCII';
$string['asciiunavailable'] = 'この画像ではASCII形式が返されませんでした。';
$string['lineprefix'] = '行';
$string['creatingmobilesession'] = 'モバイルアップロードセッションを作成しています...';
$string['waitingmobileupload'] = 'モバイルからのアップロードを待っています...';
$string['textline'] = '文章';
$string['mobilescantip'] = 'スマートフォンで QR コードを読み取り、必要ならログインして画像をアップロードしてください。';
$string['mobilesessionnotcreated'] = 'セッションはまだ作成されていません';
$string['mobilelocalhostwarning'] = 'この QR コードは localhost を使っているため、このコンピュータでしか開けません。スマートフォンからアップロードするには、ネットワークからアクセスできるサイト URL で Moodle を開くか、プラグイン設定の「モバイル用公開ベースURL」を設定してください。';
$string['mobileuploadreceived'] = 'モバイルからの認識結果を受信しました。同じQRコードで別の写真もアップロードできます。';
$string['mobileuploadexpired'] = 'このモバイルアップロードセッションは期限切れです。';
$string['mobileuploadtimeout'] = '結果待ちがタイムアウトしました。新しいセッションを作成してください。';
$string['mobilesessionfailed'] = 'モバイルセッションの作成に失敗しました:';
$string['partialselectionfailed'] = '選択したテキストを変換できませんでした。';
$string['handwritebtn'] = '数式を手書き';
$string['handwriteinstructions'] = 'Apple Pencil、スタイラス、またはマウスで書いてください。指では書けないため、手を置いても線は残りません。スクロールするには、手書き領域の外側を指でドラッグしてください。';
$string['resizehandwriting'] = 'ドラッグして手書き領域の大きさを変更';
$string['extractedfromworking'] = '作答から抽出しました';
$string['anchornotfound'] = '認識結果に {$a} が見つかりませんでした。手動で入力してください。';
$string['filledfromlastline'] = '{$a} で始まる行が見つからなかったため、作答の最後の行から入力しました。正しいか確認してください。';
$string['anchorconvertfailed'] = '認識結果に {$a} は見つかりましたが、変換できませんでした。手動で入力してください。';
$string['fallbackconvertfailed'] = '最後の行 {$a->line} から {$a->label} を読み取れませんでした。手動で入力してください。';
$string['pensize'] = 'ペンの太さ';
$string['draw'] = 'ペン';
$string['eraser'] = '消しゴム';
$string['penthin'] = '細いペン';
$string['penmedium'] = '普通のペン';
$string['penthick'] = '太いペン';
$string['undo'] = '元に戻す';
$string['clear'] = '消去';
$string['recognizestrokes'] = '手書きを認識';
$string['nostrokes'] = '先に数式を書いてください。';
$string['invalidstrokes'] = '手書きストロークデータが無効です。';
$string['emptylatex'] = '選択された数式が空です。';
$string['invalidstackexpression'] = '編集した数式を有効なSTACK入力に変換できませんでした。数式を確認して再試行してください。';
$string['stackvalidationunavailable'] = 'このサーバでSTACK入力検証を利用できません。';
$string['conversioninprogress'] = '変換と検証中...';
$string['pollingfailed'] = 'モバイル接続が一時的に中断されました。再試行中...';
$string['privacy:metadata:mathpix'] = 'アップロードされた画像と手書きストロークは数式認識のためMathpixへ送信されます。';
$string['privacy:metadata:mathpix:image'] = 'ユーザがアップロードした数式画像です。';
$string['privacy:metadata:mathpix:strokes'] = 'ユーザのペンまたはマウスから取得した手書き座標です。';
$string['privacy:metadata:session'] = '一時的なモバイルアップロードセッションと認識結果です。';
$string['privacy:metadata:session:userid'] = 'モバイルアップロードセッションを作成したユーザです。';
$string['privacy:metadata:session:rawlatex'] = 'Mathpixから返された生のLaTeXです。';
$string['privacy:metadata:session:rawascii'] = 'Mathpixから返されたAsciiMathです。';
$string['privacy:metadata:session:stack'] = '生のLaTeXから生成されたSTACK式です。';
$string['privacy:metadata:session:resulttext'] = 'Moodleページに返される認識結果です。';
$string['privacy:metadata:session:timecreated'] = 'モバイルアップロードセッションの作成時刻です。';
$string['privacy:metadata:session:timemodified'] = 'モバイルアップロードセッションの最終更新時刻です。';
$string['privacy:metadata:session:expiresat'] = 'モバイルアップロードセッションの有効期限です。';
$string['privacy:metadata:session:sessionid'] = 'QR コードとこのセッションを結び付けるランダムな ID です。';
$string['privacy:metadata:session:status'] = 'セッションがアップロード待ちか、結果を保持しているかを示します。';
$string['privacy:metadata:session:rawtext'] = 'Mathpix が返した文章を含む文書全体のテキストです。';
$string['privacy:metadata:session:recognizer'] = 'アップロードを認識したバックエンドです。';
$string['invalidevents'] = '研究イベントのデータが不正です。';
$string['finishlockbusy'] = '同じ問題の終了処理が別のリクエストで実行中です。タスクは後で再試行されます。';
$string['hand2stack:researchparticipant'] = 'Hand2STACK の研究ログ記録に参加する';
$string['hand2stack:exportlogs'] = 'Hand2STACK 研究ログをダウンロードする';
$string['hand2stack:use'] = 'Hand2STACK の手書き・画像入力を使う';
$string['cachedef_ratelimit'] = 'Hand2STACK のユーザごとの認識リクエスト回数';
$string['researchheading'] = '研究用イベントログ';
$string['researchheading_desc'] = '同意した参加者について、認識・編集・検証・挿入・提出・フィードバックの操作イベントを仮名化して記録します。小テストのコンテキストで「Hand2STACK の研究ログ記録に参加する」権限を持つユーザのみが対象で、サイト管理者は自動的には含まれません。画像と手書き座標は保存しません。';
$string['researchlogging'] = '研究用イベントログを有効にする';
$string['researchlogging_desc'] = '既定では無効です。承認された研究計画の対象となるサイト・期間でのみ有効にしてください。';
$string['researchstudyid'] = '研究ID';
$string['researchstudyid_desc'] = 'すべてのイベントに記録される識別子です（例: pilot2026a）。空欄の間はログを記録しません。仮名IDは研究IDごとに異なります。';
$string['privacy:metadata:event'] = '研究参加に同意したユーザについて記録される操作イベントです。';
$string['privacy:metadata:event:anonuserid'] = 'ユーザIDと研究IDからサイト秘密鍵で導出した仮名の参加者IDです。';
$string['privacy:metadata:event:userid'] = 'イベントを行ったユーザです。小テストが実名で記録する設定（日常利用）の場合のみ保存されます。';
$string['privacy:metadata:event:identified'] = 'イベントが実名（日常利用）と仮名（研究）のどちらで記録されたかです。';
$string['privacy:metadata:event:usageid'] = 'イベントが属する問題の受験データです。';
$string['privacy:metadata:event:eventtype'] = '認識・編集・検証・提出などの操作の種類です。';
$string['privacy:metadata:event:clienttime'] = 'ブラウザで操作が行われた時刻です。';
$string['privacy:metadata:event:payload'] = '認識結果、編集前後の式、検証結果、表示されたフィードバックなどの操作の詳細です。';
$string['privacy:metadata:event:studyid'] = 'イベントが属する研究です。';
$string['privacy:metadata:event:traceid'] = 'ページの再読み込みをまたいで、1 つの問題のイベントをまとめるランダムな ID です。';
$string['privacy:metadata:event:pageid'] = 'イベントが発生したページ読み込みのランダムな ID です。';
$string['privacy:metadata:event:eventseq'] = 'トレース内でのイベントの順番です。';
$string['privacy:metadata:event:slot'] = '受験内での問題の位置です。';
$string['privacy:metadata:event:inputname'] = 'イベントに関係する STACK の解答欄です。';
$string['privacy:metadata:event:modality'] = '解答の入力方法（アップロード、カメラ、手書き、モバイル、キーボード）です。';
$string['privacy:metadata:event:studycondition'] = '解答が属する小テストの研究条件（キーボードまたは Hand2STACK）です。';
$string['privacy:metadata:event:questionid'] = 'イベントに関係する問題です。';
$string['privacy:metadata:event:elapsedms'] = '同じトレースの前のイベントからの経過時間です。';
$string['privacy:metadata:event:servertime'] = 'サーバがイベントを受け取った時刻です。';
$string['privacy:metadata:event:eventid'] = 'イベントのランダムな ID です。同じイベントを一度だけ保存するために使われます。';
$string['privacy:metadata:event:qbankentryid'] = 'イベントに関係する問題の問題バンクエントリです。';
$string['privacy:metadata:event:questionversion'] = 'イベントに関係する問題のバージョンです。';
$string['privacy:metadata:event:pluginversion'] = 'イベントを記録した Hand2STACK のバージョンです。';
$string['privacy:metadata:event:schemaversion'] = 'イベント形式のバージョンです。';
$string['inputmode'] = '入力方式';
$string['inputmode_help'] = 'この小テストでの Hand2STACK の表示方法です。

* 通常: Hand2STACK のボタンを表示します。
* 記録のみ（ボタンなし）: 通常の STACK と同じ見た目ですが、研究に同意した参加者のキーボード入力は記録されます。研究のキーボード条件に使います。
* オフ: Hand2STACK がインストールされていないのと同じです。ボタンは表示されず、何も記録されません。

記録される各イベントには、そのときの条件（キーボードまたは Hand2STACK）が保存されます。学生が受験を始めた後は変更できません。';
$string['inputmode_normal'] = '通常（ボタンを表示）';
$string['inputmode_logonly'] = '記録のみ、ボタンなし（キーボード条件）';
$string['inputmode_off'] = 'オフ（ボタンなし、記録なし）';
$string['inputmodelocked'] = 'この小テストはすでに受験されているため、入力方式とログの記録方法は変更できません。';
$string['logidentity'] = 'ログの記録方法';
$string['logidentity_help'] = 'この小テストの研究イベントに、誰の操作かを記録するかどうかです。

* 仮名（研究）: 学習者は研究用の仮名でのみ表されます。氏名やユーザ ID を扱わない実験に使います。
* 実名（日常利用）: 各イベントに Moodle のユーザ ID も保存され、ダウンロードしたログにはユーザ ID、ユーザ名、ID ナンバー、氏名が含まれます。

どちらの場合も、記録されるのは研究参加者の権限を持つユーザのみです。学生が受験を始めた後は変更できません。';
$string['logidentity_pseudonymous'] = '仮名（研究）';
$string['logidentity_identified'] = '実名（日常利用）';
$string['exportlogs'] = 'Hand2STACK ログ';
$string['exportlogs_desc'] = 'ここで記録された研究イベントを 1 行 1 イベントでダウンロードします。学習者は研究用の仮名（anonuserid）、受験は anonattemptid で表され、usage ID は含まれません。ログの記録方法が「実名（日常利用）」の小テストのイベントには、ユーザ ID、ユーザ名、ID ナンバー、氏名も含まれます。仮名のイベントではこれらの列は空です。各行には小テスト、研究条件（keyboard または hand2stack）、問題の最終状態と得点も含まれます。';
$string['exportformathint'] = '分析には CSV または JSON を推奨します。表計算ソフトのセルは最大 32,767 文字のため、Excel や ODS では長い payload が切り捨てられることがあります。';
$string['exportlogsadmin'] = 'Hand2STACK 研究ログ';
$string['exportnoevents'] = 'ここではまだ研究イベントが記録されていません。';
$string['exportallcourses'] = 'すべてのコースと問題プレビュー';
$string['exporteventcount'] = '{$a} 件のイベント';
$string['exportdownload'] = 'ログのダウンロード形式';
$string['recognizer_claude'] = 'Claude（Anthropic）';
$string['claudeapikey'] = 'Anthropic APIキー';
$string['claudeapikey_desc'] = 'Claudeは画像を読み取り、学習者の解答を訂正せずにそのまま書き起こします。AsciiMathは自由記述の途中式にだけ使われ、解答の行はLaTeX変換で確認されます。手書きはストロークを描いた画像として送信されます。Anthropic APIのキーです。Moodle設定に保存され、ブラウザには送信されません。Anthropicは既定ではAPIの入力をモデルの学習に使いません。実験の前に組織のデータ保持条件を確認してください。';
$string['claudemodel'] = 'Claudeモデル';
$string['claudemodel_desc'] = 'モデルID（例：claude-opus-5-5）です。実験全体で同じモデルを使ってください。';
$string['claudeeffort'] = '推論の度合い';
$string['claudeeffort_desc'] = '回答前にモデルがどれだけ推論するかです。高いほど遅く、費用もかかります。';
$string['claudeeffort_low'] = '低';
$string['claudeeffort_medium'] = '中';
$string['claudeeffort_high'] = '高';
$string['claudetimeout'] = 'Claudeのタイムアウト（秒）';
$string['claudetimeout_desc'] = 'Claudeの応答を待つ時間です。ClaudeはMathpixより時間がかかることが多いです。Moodleの前にあるWebサーバやリバースプロキシのタイムアウト（多くは60秒）の方が短い場合は、それより短くしてください。そうしないと、学習者にはClaudeのエラーではなくそのサーバのエラーが表示されます。';
$string['generalheading'] = '一般';
$string['missingclaudecredentials'] = 'Anthropic APIキーが設定されていません。';
$string['clauderequestfailed'] = 'Claudeへのリクエストに失敗しました。';
$string['claudeinvalidresponse'] = 'Claudeから無効な応答が返されました。';
$string['clauderefused'] = 'Claudeはこの画像の書き起こしを断りました。';
$string['gdrequired'] = '手書きをこの認識バックエンドに送るにはPHPのGD拡張が必要です。';
$string['privacy:metadata:claude'] = '認識バックエンドがClaudeの場合、アップロードされた画像と手書きストロークを描いた画像は書き起こしのためAnthropicへ送信されます。';
$string['privacy:metadata:claude:image'] = 'ユーザがアップロードした数式画像です。';
$string['privacy:metadata:claude:strokes'] = 'ユーザのペンまたはマウスから取得した手書きを描いた画像です。';
$string['recognizer_deepseek'] = 'DeepSeek';
$string['deepseekapikey'] = 'DeepSeek APIキー';
$string['deepseekapikey_desc'] = 'DeepSeekはClaudeと同じ書き起こしの指示を受けます。AsciiMathは自由記述の途中式にだけ使われ、解答の行はLaTeX変換で確認されます。手書きはストロークを描いた画像として送信されます。学習者の画像はDeepSeekのサーバで処理されます。実験の前に、倫理審査とデータ保護の規則で認められているか確認してください。DeepSeek APIのキーです。Moodle設定に保存され、ブラウザには送信されません。';
$string['deepseekmodel'] = 'DeepSeekモデル';
$string['deepseekmodel_desc'] = 'モデルIDです。画像を受け付けるモデルが必要です（deepseek-flashは対応）。実験全体で同じモデルを使ってください。';
$string['deepseektimeout'] = 'DeepSeekのタイムアウト（秒）';
$string['deepseektimeout_desc'] = 'DeepSeekの応答を待つ時間です。Moodleの前にあるWebサーバやリバースプロキシのタイムアウト（多くは60秒）の方が短い場合は、それより短くしてください。';
$string['missingdeepseekcredentials'] = 'DeepSeek APIキーが設定されていません。';
$string['deepseekrequestfailed'] = 'DeepSeekへのリクエストに失敗しました。';
$string['deepseekinvalidresponse'] = 'DeepSeekから無効な応答が返されました。';
$string['deepseekrefused'] = 'DeepSeekはこの画像の書き起こしを断りました。';
$string['privacy:metadata:deepseek'] = '認識バックエンドがDeepSeekの場合、アップロードされた画像と手書きストロークを描いた画像は書き起こしのためDeepSeekへ送信されます。';
$string['privacy:metadata:deepseek:image'] = 'ユーザがアップロードした数式画像です。';
$string['privacy:metadata:deepseek:strokes'] = 'ユーザのペンまたはマウスから取得した手書きを描いた画像です。';
